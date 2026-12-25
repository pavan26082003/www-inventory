-- HRMS Employee Master cleanup + professional PMS demo organization seed
-- Source of truth: local hrms_db, brand_id=1, audited 2026-09-26.
--
-- SAFETY: this script is deliberately inert by default. Review the pre-audit
-- result sets and the exact backup before changing this value to 1.
SET @PMS_DEMO_ORG_ENABLE := 0;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- PRE-CLEANUP AUDIT (always read-only)
-- ---------------------------------------------------------------------------
SELECT
    COUNT(*) AS employee_master_total,
    SUM(status='active') AS active_employees,
    SUM(status<>'active') AS inactive_employees
FROM hrms_users
WHERE brand_id=1;

SELECT
    id,
    factor_user_id,
    external_user_id,
    employee_code,
    display_name,
    work_email,
    status,
    created_at,
    'CONFIRMED_AUTOMATED_FIXTURE' AS classification,
    'Exact Exit V2 QA run code + reserved example.test identity + fixture role name' AS evidence
FROM hrms_users
WHERE brand_id=1
  AND employee_code IN (
      'EXITV2_20260801102254_3727_PRIMARY',
      'EXITV2_20260801102254_3727_RECIPIENT',
      'EXITV2_20260801102254_3727_APPROVER',
      'EXITV2_20260801103534_8546_PRIMARY',
      'EXITV2_20260801103534_8546_RECIPIENT',
      'EXITV2_20260801103534_8546_APPROVER'
  )
ORDER BY id;

SELECT
    u.id,
    u.employee_code,
    u.display_name,
    u.work_email,
    u.status,
    CASE
        WHEN u.employee_code REGEXP '^(TM-?DEMO-|PMS-DEMO-)' OR u.work_email LIKE '%@talentdemo.test'
            THEN 'CONFIRMED_DEMO_DATA'
        ELSE 'UNKNOWN'
    END AS classification,
    'Preserved: not eligible for automated deletion in this pass' AS decision
FROM hrms_users u
WHERE u.brand_id=1
  AND (
      UPPER(COALESCE(u.display_name,'')) REGEXP '(TEST|QA|FIXTURE|PRIMARY|APPROVER|RECIPIENT|DEMO)'
      OR UPPER(COALESCE(u.employee_code,'')) REGEXP '(TEST|QA|FIXTURE|PRIMARY|APPROVER|RECIPIENT|DEMO|ATTAPI)'
      OR LOWER(COALESCE(u.work_email,'')) LIKE '%demo%'
  )
  AND u.employee_code NOT IN (
      'EXITV2_20260801102254_3727_PRIMARY',
      'EXITV2_20260801102254_3727_RECIPIENT',
      'EXITV2_20260801102254_3727_APPROVER',
      'EXITV2_20260801103534_8546_PRIMARY',
      'EXITV2_20260801103534_8546_RECIPIENT',
      'EXITV2_20260801103534_8546_APPROVER'
  )
ORDER BY u.id;

DROP PROCEDURE IF EXISTS pms_demo_organization_cleanup_seed;
DELIMITER $$
CREATE PROCEDURE pms_demo_organization_cleanup_seed()
main: BEGIN
    DECLARE v_brand_id BIGINT UNSIGNED DEFAULT 1;
    DECLARE v_actor_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_branch_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_fixture_count INT DEFAULT 0;
    DECLARE v_prod_department_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_prod_org_unit_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_subject_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_manager_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_hod_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_period_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_framework_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_kra_id BIGINT UNSIGNED DEFAULT 0;

    IF COALESCE(@PMS_DEMO_ORG_ENABLE,0) <> 1 THEN
        SELECT
            'NOT EXECUTED' AS status,
            'Set @PMS_DEMO_ORG_ENABLE := 1 only after reviewing the audit and backup.' AS message;
        LEAVE main;
    END IF;

    START TRANSACTION;

    SELECT id INTO v_actor_id
    FROM hrms_users
    WHERE brand_id=v_brand_id AND status='active'
      AND id IN (
          SELECT ur.user_id
          FROM hrms_user_roles ur
          INNER JOIN hrms_roles r ON r.id=ur.role_id
          WHERE ur.brand_id=v_brand_id AND r.role_key='admin'
      )
    ORDER BY id
    LIMIT 1;

    IF v_actor_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='PMS demo seed requires one active brand admin.';
    END IF;

    SELECT id INTO v_branch_id
    FROM hrms_branches
    WHERE brand_id=v_brand_id AND status='active'
    ORDER BY id
    LIMIT 1;

    IF v_branch_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='PMS demo seed requires one active branch.';
    END IF;

    -- -----------------------------------------------------------------------
    -- CONFIRMED FIXTURE CLASSIFICATION
    -- Exact natural identifiers only. No name-based deletion is permitted.
    -- -----------------------------------------------------------------------
    DROP TEMPORARY TABLE IF EXISTS tmp_pms_fixture_users;
    CREATE TEMPORARY TABLE tmp_pms_fixture_users (
        employee_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
        employee_code VARCHAR(80) NOT NULL,
        test_run_key VARCHAR(80) NOT NULL,
        classification VARCHAR(40) NOT NULL,
        evidence VARCHAR(255) NOT NULL
    ) ENGINE=MEMORY;

    INSERT INTO tmp_pms_fixture_users (employee_id,employee_code,test_run_key,classification,evidence)
    SELECT
        id,
        employee_code,
        CASE
            WHEN employee_code LIKE 'EXITV2_20260801102254_3727_%' THEN 'EXITV2_20260801102254_3727'
            ELSE 'EXITV2_20260801103534_8546'
        END,
        'CONFIRMED_AUTOMATED_FIXTURE',
        'Exact Exit V2 QA code, example.test address and Exit Fixture role identity'
    FROM hrms_users
    WHERE brand_id=v_brand_id
      AND employee_code IN (
          'EXITV2_20260801102254_3727_PRIMARY',
          'EXITV2_20260801102254_3727_RECIPIENT',
          'EXITV2_20260801102254_3727_APPROVER',
          'EXITV2_20260801103534_8546_PRIMARY',
          'EXITV2_20260801103534_8546_RECIPIENT',
          'EXITV2_20260801103534_8546_APPROVER'
      )
      AND work_email LIKE '%@example.test'
      AND display_name IN ('Exit Fixture PRIMARY','Exit Fixture RECIPIENT','Exit Fixture APPROVER');

    SELECT COUNT(*) INTO v_fixture_count FROM tmp_pms_fixture_users;
    IF v_fixture_count NOT IN (0,6) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT='Cleanup stopped: fixture manifest is partial; expected all six original fixtures or an already-clean zero.';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_fixture_exit_records;
    CREATE TEMPORARY TABLE tmp_pms_fixture_exit_records (id BIGINT UNSIGNED NOT NULL PRIMARY KEY) ENGINE=MEMORY;
    INSERT IGNORE INTO tmp_pms_fixture_exit_records (id)
    SELECT DISTINCT e.id
    FROM hrms_exit_records e
    WHERE e.brand_id=v_brand_id
      AND e.user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    INSERT IGNORE INTO tmp_pms_fixture_exit_records (id)
    SELECT DISTINCT e.id
    FROM hrms_exit_records e
    WHERE e.brand_id=v_brand_id
      AND e.requested_by_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_fixture_daily;
    CREATE TEMPORARY TABLE tmp_pms_fixture_daily (id BIGINT UNSIGNED NOT NULL PRIMARY KEY) ENGINE=MEMORY;
    INSERT INTO tmp_pms_fixture_daily (id)
    SELECT d.id FROM hrms_daily_attendance d
    WHERE d.brand_id=v_brand_id AND d.user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_fixture_payroll_items;
    CREATE TEMPORARY TABLE tmp_pms_fixture_payroll_items (id BIGINT UNSIGNED NOT NULL PRIMARY KEY) ENGINE=MEMORY;
    INSERT INTO tmp_pms_fixture_payroll_items (id)
    SELECT p.id FROM hrms_payroll_run_items p
    WHERE p.brand_id=v_brand_id AND p.user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);

    -- Payroll and attendance children first.
    DELETE FROM hrms_payroll_audit_logs
    WHERE payroll_run_item_id IN (SELECT id FROM tmp_pms_fixture_payroll_items);
    DELETE FROM hrms_payroll_erp_export_items
    WHERE payroll_run_item_id IN (SELECT id FROM tmp_pms_fixture_payroll_items)
       OR user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_payroll_run_item_components
    WHERE payroll_run_item_id IN (SELECT id FROM tmp_pms_fixture_payroll_items)
       OR user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_payslips
    WHERE payroll_run_item_id IN (SELECT id FROM tmp_pms_fixture_payroll_items)
       OR user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_payroll_run_items WHERE id IN (SELECT id FROM tmp_pms_fixture_payroll_items);

    DELETE FROM hrms_attendance_correction_notes
    WHERE correction_id IN (
        SELECT c.id FROM hrms_attendance_corrections c
        WHERE c.daily_attendance_id IN (SELECT id FROM tmp_pms_fixture_daily)
    );
    DELETE FROM hrms_attendance_correction_notes
    WHERE correction_id IN (
        SELECT c.id FROM hrms_attendance_corrections c
        WHERE c.user_id IN (SELECT employee_id FROM tmp_pms_fixture_users)
    );
    DELETE FROM hrms_attendance_correction_notes
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_attendance_corrections
    WHERE daily_attendance_id IN (SELECT id FROM tmp_pms_fixture_daily);
    DELETE FROM hrms_attendance_corrections
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_attendance_corrections
    WHERE requested_by_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_attendance_corrections
    WHERE reviewed_by_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_manual_attendance_items
    WHERE daily_attendance_id IN (SELECT id FROM tmp_pms_fixture_daily)
       OR user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_attendance_punches
    WHERE daily_attendance_id IN (SELECT id FROM tmp_pms_fixture_daily)
       OR user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_daily_attendance WHERE id IN (SELECT id FROM tmp_pms_fixture_daily);
    DELETE FROM hrms_monthly_attendance_summaries
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);

    -- Exit fixture-owned child records in dependency order.
    DELETE FROM hrms_exit_task_evidence
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_task_dependencies
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_task_waivers
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_task_waivers
    WHERE requested_by_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_task_waivers
    WHERE decided_by_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_tasks
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_workstreams
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_knowledge_transfer_items
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records)
       OR recipient_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_knowledge_transfer_plans
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records)
       OR owner_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_interviews
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_integration_links
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_access_actions
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_acknowledgements
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_documents
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_replacement_links
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_notification_deliveries
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_case_approvals
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_case_participants
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_case_reviews
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records)
       OR reviewer_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_notice_details
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_case_events
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_case_events
    WHERE employee_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_case_events
    WHERE actor_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_exit_checklist_items
    WHERE exit_record_id IN (SELECT id FROM tmp_pms_fixture_exit_records);
    DELETE FROM hrms_exit_records WHERE id IN (SELECT id FROM tmp_pms_fixture_exit_records);

    -- Other fixture-owned direct references discovered by the dependency audit.
    DELETE FROM hrms_hr_case_notifications
    WHERE recipient_user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_hr_case_participants
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_user_permission_overrides
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_user_roles
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_user_shift_assignments
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_employee_position_assignments
    WHERE employee_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_employee_job_assignments
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);
    DELETE FROM hrms_employee_employment_periods
    WHERE user_id IN (SELECT employee_id FROM tmp_pms_fixture_users);

    DELETE u
    FROM hrms_users u
    INNER JOIN tmp_pms_fixture_users f ON f.employee_id=u.id
    WHERE u.brand_id=v_brand_id AND f.classification='CONFIRMED_AUTOMATED_FIXTURE';

    -- -----------------------------------------------------------------------
    -- PROFESSIONAL DEMO ORGANIZATION
    -- Existing legitimate department codes are reused. Sales is added only if
    -- absent. All new employees are non-login identities unless already linked
    -- to a valid Factor user.
    -- -----------------------------------------------------------------------
    INSERT INTO hrms_departments
        (brand_id,branch_id,department_name,department_code,description,status,created_at,updated_at)
    SELECT v_brand_id,v_branch_id,'Sales','AF-SALES',
           'Professional demo organization sales team','active',NOW(),NOW()
    FROM DUAL
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_departments WHERE brand_id=v_brand_id AND department_code='AF-SALES'
    );

    UPDATE hrms_departments
    SET status='active',updated_at=NOW()
    WHERE brand_id=v_brand_id
      AND department_code IN ('AF-OPS-PROD','AF-CORP-HR','AF-CORP-FIN','AF-OPS-WH','AF-SALES');

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_demo_people;
    CREATE TEMPORARY TABLE tmp_pms_demo_people (
        employee_code VARCHAR(80) NOT NULL PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        display_name VARCHAR(200) NOT NULL,
        department_code VARCHAR(80) NOT NULL,
        designation_code VARCHAR(80) NOT NULL,
        designation_name VARCHAR(160) NOT NULL,
        reports_to_code VARCHAR(80) NULL,
        is_hod TINYINT(1) NOT NULL DEFAULT 0,
        is_existing_demo TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=MEMORY;

    INSERT INTO tmp_pms_demo_people VALUES
    ('EMP002','Harish','Kumar','Harish Kumar','AF-OPS-PROD','PMS-PROD-HOD','Production Head','',1,1),
    ('EMP003','Rahul','Kumar','Rahul Kumar','AF-OPS-PROD','PMS-PROD-MGR','Production Manager','EMP002',0,1),
    ('TM-DEMO-SYNC-001','Naveen','Varma','Naveen Varma','AF-OPS-PROD','PMS-PROD-ENG','Production Engineer','EMP003',0,1),
    ('EMP004','Neha','Reddy','Neha Reddy','AF-OPS-PROD','PMS-PROD-ENG','Production Engineer','EMP003',0,1),
    ('EMP006','Meena','Iyer','Meena Iyer','AF-OPS-PROD','PMS-PROD-QA','Quality Engineer','EMP003',0,1),
    ('EMP007','Arjun','Naik','Arjun Naik','AF-OPS-PROD','PMS-PROD-TECH','Production Technician','EMP003',0,1),
    ('PMS-DEMO-HR-HOD','Priya','Nair','Priya Nair','AF-CORP-HR','PMS-HR-HOD','Head of Human Resources','',1,0),
    ('PMS-DEMO-HR-MGR','Sneha','Iyer','Sneha Iyer','AF-CORP-HR','PMS-HR-MGR','HR Manager','PMS-DEMO-HR-HOD',0,0),
    ('TM-DEMO-EXIT-001','Anita','Joseph','Anita Joseph','AF-CORP-HR','PMS-HR-ASC','HR Associate','PMS-DEMO-HR-MGR',0,1),
    ('PMS-DEMO-FIN-HOD','Pooja','Shah','Pooja Shah','AF-CORP-FIN','PMS-FIN-HOD','Finance Head','',1,0),
    ('PMS-DEMO-FIN-MGR','Vivek','Menon','Vivek Menon','AF-CORP-FIN','PMS-FIN-MGR','Accounts Manager','PMS-DEMO-FIN-HOD',0,0),
    ('PMS-DEMO-FIN-ACC','Kavya','Reddy','Kavya Reddy','AF-CORP-FIN','PMS-FIN-ACC','Accountant','PMS-DEMO-FIN-MGR',0,0),
    ('PMS-DEMO-FIN-EXE','Nikhil','Joshi','Nikhil Joshi','AF-CORP-FIN','PMS-FIN-EXE','Finance Executive','PMS-DEMO-FIN-MGR',0,0),
    ('PMS-DEMO-SALES-HOD','Aditya','Rao','Aditya Rao','AF-SALES','PMS-SALES-HOD','Sales Head','',1,0),
    ('PMS-DEMO-SALES-MGR','Karan','Malhotra','Karan Malhotra','AF-SALES','PMS-SALES-MGR','Sales Manager','PMS-DEMO-SALES-HOD',0,0),
    ('PMS-DEMO-SALES-EX1','Riya','Gupta','Riya Gupta','AF-SALES','PMS-SALES-EXE','Sales Executive','PMS-DEMO-SALES-MGR',0,0),
    ('PMS-DEMO-SALES-EX2','Ananya','Kapoor','Ananya Kapoor','AF-SALES','PMS-SALES-EXE','Sales Executive','PMS-DEMO-SALES-MGR',0,0),
    ('PMS-DEMO-WH-HOD','Meera','Kulkarni','Meera Kulkarni','AF-OPS-WH','PMS-WH-HOD','Operations Head','',1,0),
    ('PMS-DEMO-WH-MGR','Rohan','Verma','Rohan Verma','AF-OPS-WH','PMS-WH-MGR','Warehouse Manager','PMS-DEMO-WH-HOD',0,0),
    ('PMS-DEMO-WH-EXE','Aarav','Mehta','Aarav Mehta','AF-OPS-WH','PMS-WH-EXE','Warehouse Executive','PMS-DEMO-WH-MGR',0,0),
    ('PMS-DEMO-WH-FLD','Arjun','Patel','Arjun Patel','AF-OPS-WH','PMS-WH-FLD','Field Associate','PMS-DEMO-WH-MGR',0,0);

    INSERT INTO hrms_designations
        (brand_id,department_id,designation_name,designation_code,description,status,created_at,updated_at)
    SELECT DISTINCT
        v_brand_id,d.id,p.designation_name,p.designation_code,
        'Professional PMS demo organization designation','active',NOW(),NOW()
    FROM tmp_pms_demo_people p
    INNER JOIN hrms_departments d
        ON d.brand_id=v_brand_id AND d.department_code=p.department_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_designations x
        WHERE x.brand_id=v_brand_id AND x.designation_code=p.designation_code
    );

    INSERT INTO hrms_users
        (brand_id,branch_id,department_id,designation_id,employee_code,first_name,last_name,display_name,
         user_type,can_login,joining_date,employment_type,employment_stage,main_user_sync_status,status,created_at,updated_at)
    SELECT
        v_brand_id,v_branch_id,d.id,des.id,p.employee_code,p.first_name,p.last_name,p.display_name,
        'employee',0,'2026-01-01','full_time','confirmed','pending','active',NOW(),NOW()
    FROM tmp_pms_demo_people p
    INNER JOIN hrms_departments d
        ON d.brand_id=v_brand_id AND d.department_code=p.department_code
    INNER JOIN hrms_designations des
        ON des.brand_id=v_brand_id AND des.designation_code=p.designation_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_users u WHERE u.brand_id=v_brand_id AND u.employee_code=p.employee_code
    );

    -- Update only controlled demo identities from the manifest; Factor linkage,
    -- login flags and email identities are intentionally preserved.
    UPDATE hrms_users u
    INNER JOIN tmp_pms_demo_people p ON p.employee_code=u.employee_code
    INNER JOIN hrms_departments d ON d.brand_id=u.brand_id AND d.department_code=p.department_code
    INNER JOIN hrms_designations des ON des.brand_id=u.brand_id AND des.designation_code=p.designation_code
    SET u.branch_id=v_branch_id,
        u.department_id=d.id,
        u.designation_id=des.id,
        u.first_name=p.first_name,
        u.last_name=p.last_name,
        u.display_name=p.display_name,
        u.employment_type='full_time',
        u.employment_stage='confirmed',
        u.status='active',
        u.updated_at=NOW()
    WHERE u.brand_id=v_brand_id;

    INSERT INTO hrms_employee_employment_periods
        (brand_id,user_id,period_no,employee_code,joining_date,employment_type,employment_stage,source_type,status,created_at,updated_at)
    SELECT
        v_brand_id,u.id,1,u.employee_code,COALESCE(u.joining_date,'2026-01-01'),
        'full_time','confirmed','direct_add','active',NOW(),NOW()
    FROM tmp_pms_demo_people p
    INNER JOIN hrms_users u ON u.brand_id=v_brand_id AND u.employee_code=p.employee_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_employee_employment_periods ep
        WHERE ep.brand_id=v_brand_id AND ep.user_id=u.id AND ep.status='active'
    );

    -- Resolve department HODs from natural employee codes.
    UPDATE hrms_departments d
    INNER JOIN tmp_pms_demo_people p ON p.department_code=d.department_code AND p.is_hod=1
    INNER JOIN hrms_users u ON u.brand_id=d.brand_id AND u.employee_code=p.employee_code
    SET d.manager_user_id=u.id,d.status='active',d.updated_at=NOW()
    WHERE d.brand_id=v_brand_id;

    -- End only conflicting current assignments, then add the desired active one.
    UPDATE hrms_employee_job_assignments ja
    INNER JOIN hrms_users u ON u.id=ja.user_id AND u.brand_id=ja.brand_id
    INNER JOIN tmp_pms_demo_people p ON p.employee_code=u.employee_code
    INNER JOIN hrms_departments d ON d.brand_id=ja.brand_id AND d.department_code=p.department_code
    LEFT JOIN hrms_users manager_u ON manager_u.brand_id=ja.brand_id AND manager_u.employee_code=p.reports_to_code
    SET ja.status='inactive',ja.effective_to=CURDATE(),ja.updated_by_user_id=v_actor_id,ja.updated_at=NOW()
    WHERE ja.brand_id=v_brand_id AND ja.status='active'
      AND (
          COALESCE(ja.department_id,0)<>d.id
          OR COALESCE(ja.reports_to_user_id,0)<>COALESCE(manager_u.id,v_actor_id)
      );

    INSERT INTO hrms_employee_job_assignments
        (brand_id,user_id,branch_id,department_id,designation_id,reports_to_user_id,
         effective_from,change_type,source_module,source_reference_id,change_note,status,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT
        v_brand_id,u.id,v_branch_id,d.id,des.id,COALESCE(manager_u.id,v_actor_id),
        '2026-01-01','migration','performance',NULL,
        'Professional demo organization assignment','active',v_actor_id,v_actor_id,NOW(),NOW()
    FROM tmp_pms_demo_people p
    INNER JOIN hrms_users u ON u.brand_id=v_brand_id AND u.employee_code=p.employee_code
    INNER JOIN hrms_departments d ON d.brand_id=v_brand_id AND d.department_code=p.department_code
    INNER JOIN hrms_designations des ON des.brand_id=v_brand_id AND des.designation_code=p.designation_code
    LEFT JOIN hrms_users manager_u ON manager_u.brand_id=v_brand_id AND manager_u.employee_code=p.reports_to_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_employee_job_assignments ja
        WHERE ja.brand_id=v_brand_id AND ja.user_id=u.id AND ja.status='active'
          AND ja.department_id=d.id
          AND COALESCE(ja.reports_to_user_id,0)=COALESCE(manager_u.id,v_actor_id)
    );

    -- -----------------------------------------------------------------------
    -- APPRAISAL-READY PRODUCTION TEAM POSITION HIERARCHY
    -- HOD -> Manager -> subject and three peers.
    -- -----------------------------------------------------------------------
    SELECT id INTO v_prod_department_id
    FROM hrms_departments WHERE brand_id=v_brand_id AND department_code='AF-OPS-PROD' LIMIT 1;

    SELECT id INTO v_prod_org_unit_id
    FROM hrms_org_units WHERE brand_id=v_brand_id AND code='AF-OPS-PROD' LIMIT 1;

    IF v_prod_department_id=0 OR v_prod_org_unit_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Production department/org unit is missing.';
    END IF;

    SELECT id INTO v_hod_id FROM hrms_users
    WHERE brand_id=v_brand_id AND employee_code='EMP002' AND status='active' LIMIT 1;
    SELECT id INTO v_manager_id FROM hrms_users
    WHERE brand_id=v_brand_id AND employee_code='EMP003' AND status='active' LIMIT 1;
    SELECT id INTO v_subject_id FROM hrms_users
    WHERE brand_id=v_brand_id AND employee_code='TM-DEMO-SYNC-001' AND status='active' LIMIT 1;

    UPDATE hrms_org_units
    SET head_employee_id=v_hod_id,status='active',updated_by_user_id=v_actor_id,updated_at=NOW()
    WHERE id=v_prod_org_unit_id AND brand_id=v_brand_id;

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_demo_positions;
    CREATE TEMPORARY TABLE tmp_pms_demo_positions (
        position_code VARCHAR(80) NOT NULL PRIMARY KEY,
        position_name VARCHAR(160) NOT NULL,
        designation_code VARCHAR(80) NOT NULL,
        reports_to_code VARCHAR(80) NULL,
        approved_headcount INT NOT NULL
    ) ENGINE=MEMORY;
    INSERT INTO tmp_pms_demo_positions VALUES
    ('PMS-PROD-HOD','Production Head','PMS-PROD-HOD','',1),
    ('PMS-PROD-MGR','Production Manager','PMS-PROD-MGR','PMS-PROD-HOD',1),
    ('PMS-PROD-ENG','Production Engineer','PMS-PROD-ENG','PMS-PROD-MGR',2),
    ('PMS-PROD-QA','Quality Engineer','PMS-PROD-QA','PMS-PROD-MGR',1),
    ('PMS-PROD-TECH','Production Technician','PMS-PROD-TECH','PMS-PROD-MGR',1);

    INSERT INTO hrms_positions
        (brand_id,org_unit_id,designation_id,branch_id,position_code,position_name,
         employment_type,approved_headcount,minimum_headcount,status,effective_from,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT
        v_brand_id,v_prod_org_unit_id,d.id,v_branch_id,p.position_code,p.position_name,
        'full_time',p.approved_headcount,1,'active','2026-01-01',v_actor_id,v_actor_id,NOW(),NOW()
    FROM tmp_pms_demo_positions p
    INNER JOIN hrms_designations d ON d.brand_id=v_brand_id AND d.designation_code=p.designation_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_positions x WHERE x.brand_id=v_brand_id AND x.position_code=p.position_code
    );

    UPDATE hrms_positions child
    INNER JOIN tmp_pms_demo_positions spec ON spec.position_code=child.position_code
    LEFT JOIN hrms_positions parent
        ON parent.brand_id=child.brand_id AND parent.position_code=spec.reports_to_code
    SET child.reports_to_position_id=parent.id,
        child.status='active',
        child.updated_by_user_id=v_actor_id,
        child.updated_at=NOW()
    WHERE child.brand_id=v_brand_id;

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_demo_prod_assignments;
    CREATE TEMPORARY TABLE tmp_pms_demo_prod_assignments (
        employee_code VARCHAR(80) NOT NULL PRIMARY KEY,
        position_code VARCHAR(80) NOT NULL,
        seat_code VARCHAR(100) NOT NULL
    ) ENGINE=MEMORY;
    INSERT INTO tmp_pms_demo_prod_assignments VALUES
    ('EMP002','PMS-PROD-HOD','PMS-DEMO-SEAT-PROD-HOD'),
    ('EMP003','PMS-PROD-MGR','PMS-DEMO-SEAT-PROD-MGR'),
    ('TM-DEMO-SYNC-001','PMS-PROD-ENG','PMS-DEMO-SEAT-PROD-SUBJECT'),
    ('EMP004','PMS-PROD-ENG','PMS-DEMO-SEAT-PROD-PEER1'),
    ('EMP006','PMS-PROD-QA','PMS-DEMO-SEAT-PROD-PEER2'),
    ('EMP007','PMS-PROD-TECH','PMS-DEMO-SEAT-PROD-PEER3');

    INSERT INTO hrms_position_seats
        (brand_id,position_id,seat_code,control_status,effective_from,created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,p.id,a.seat_code,'active','2026-01-01',v_actor_id,v_actor_id,NOW(),NOW()
    FROM tmp_pms_demo_prod_assignments a
    INNER JOIN hrms_positions p ON p.brand_id=v_brand_id AND p.position_code=a.position_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_position_seats s WHERE s.brand_id=v_brand_id AND s.seat_code=a.seat_code
    );

    UPDATE hrms_employee_position_assignments epa
    INNER JOIN hrms_users u ON u.id=epa.employee_id AND u.brand_id=epa.brand_id
    INNER JOIN tmp_pms_demo_prod_assignments a ON a.employee_code=u.employee_code
    INNER JOIN hrms_positions p ON p.brand_id=epa.brand_id AND p.position_code=a.position_code
    INNER JOIN hrms_position_seats s ON s.brand_id=epa.brand_id AND s.seat_code=a.seat_code
    SET epa.status='ended',epa.effective_to=CURDATE(),epa.updated_by_user_id=v_actor_id,epa.updated_at=NOW()
    WHERE epa.brand_id=v_brand_id AND epa.status='active' AND epa.is_primary=1
      AND (epa.position_id<>p.id OR epa.seat_id<>s.id);

    INSERT INTO hrms_employee_position_assignments
        (brand_id,employee_id,position_id,seat_id,assignment_type,is_primary,effective_from,status,
         reason,source_type,created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT
        v_brand_id,u.id,p.id,s.id,'transfer',1,'2026-01-01','active',
        'Professional PMS demo organization','migration',v_actor_id,v_actor_id,NOW(),NOW()
    FROM tmp_pms_demo_prod_assignments a
    INNER JOIN hrms_users u ON u.brand_id=v_brand_id AND u.employee_code=a.employee_code
    INNER JOIN hrms_positions p ON p.brand_id=v_brand_id AND p.position_code=a.position_code
    INNER JOIN hrms_position_seats s ON s.brand_id=v_brand_id AND s.seat_code=a.seat_code
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_employee_position_assignments x
        WHERE x.brand_id=v_brand_id AND x.employee_id=u.id AND x.position_id=p.id
          AND x.seat_id=s.id AND x.status='active' AND x.is_primary=1
    );

    -- Limit the default appraisal framework to the QA subject. This keeps other
    -- real/possibly-real employees out of the seeded QA appraisal population.
    SELECT id INTO v_framework_id
    FROM hrms_performance_frameworks
    WHERE brand_id=v_brand_id AND purpose='appraisal' AND status='active'
    ORDER BY is_default DESC,id DESC
    LIMIT 1;

    IF v_framework_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No active appraisal framework is available.';
    END IF;

    IF NOT (
        (SELECT COUNT(*) FROM hrms_performance_framework_applicability
         WHERE brand_id=v_brand_id AND framework_id=v_framework_id)=1
        AND
        (SELECT COUNT(*) FROM hrms_performance_framework_applicability
         WHERE brand_id=v_brand_id AND framework_id=v_framework_id
           AND scope_type='selected_employee' AND employee_id=v_subject_id)=1
    ) THEN
        DELETE FROM hrms_performance_framework_applicability
        WHERE brand_id=v_brand_id AND framework_id=v_framework_id;
        INSERT INTO hrms_performance_framework_applicability
            (brand_id,framework_id,scope_type,employee_id,created_by_user_id,created_at)
        VALUES (v_brand_id,v_framework_id,'selected_employee',v_subject_id,v_actor_id,NOW());
    END IF;

    -- Seed only raw Attendance facts for the subject. Appraisal source-score
    -- tables are intentionally untouched.
    SELECT id INTO v_period_id
    FROM hrms_performance_periods
    WHERE brand_id=v_brand_id AND status='active'
    ORDER BY (period_type='annual') DESC,start_date DESC,id DESC
    LIMIT 1;

    IF v_period_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No active Performance period is available.';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_attendance_offsets;
    CREATE TEMPORARY TABLE tmp_pms_attendance_offsets (day_offset INT NOT NULL PRIMARY KEY) ENGINE=MEMORY;
    INSERT INTO tmp_pms_attendance_offsets VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12),(13),(14);

    INSERT INTO hrms_daily_attendance
        (brand_id,branch_id,user_id,department_id,designation_id,attendance_date,
         scheduled_start_time,scheduled_end_time,check_in_at,check_out_at,work_minutes,
         late_minutes,early_leave_minutes,overtime_minutes,status,approval_status,source,
         attendance_source_key,evidence_status,is_manual,is_correction_applied,notes,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT
        v_brand_id,u.branch_id,u.id,u.department_id,u.designation_id,
        DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY),
        '09:00:00','18:00:00',
        CONCAT(DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY),' 09:00:00'),
        CONCAT(DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY),' 18:00:00'),
         480,0,0,0,'present','confirmed','system',
        CONCAT('pms-demo-org:',u.id,':',DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY)),
        'not_required',0,0,'Professional PMS demo attendance',v_actor_id,v_actor_id,NOW(),NOW()
    FROM hrms_users u
    INNER JOIN hrms_performance_periods pp ON pp.id=v_period_id AND pp.brand_id=v_brand_id
    INNER JOIN tmp_pms_attendance_offsets o
    WHERE u.id=v_subject_id
      AND DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY)>=pp.start_date
      AND DAYOFWEEK(DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY)) NOT IN (1,7)
      AND NOT EXISTS (
          SELECT 1 FROM hrms_daily_attendance da
          WHERE da.brand_id=v_brand_id AND da.user_id=v_subject_id
            AND da.attendance_date=DATE_SUB(LEAST(CURDATE(),pp.end_date),INTERVAL o.day_offset DAY)
      );

    -- Seed an assigned KRA and three pending KPIs. Progress, evidence,
    -- verification and final scores must be produced by the application workflow.
    SELECT id INTO v_kra_id
    FROM hrms_performance_objectives
    WHERE brand_id=v_brand_id AND performance_period_id=v_period_id
      AND employee_id=v_subject_id AND title='Production Delivery & Quality'
    ORDER BY id DESC LIMIT 1;

    IF v_kra_id=0 THEN
        INSERT INTO hrms_performance_objectives
            (brand_id,performance_period_id,employee_id,manager_id,title,description,start_date,due_date,
             weight,employee_progress,status,manager_verification_status,created_by_user_id,updated_by_user_id,created_at,updated_at)
        SELECT
            v_brand_id,v_period_id,v_subject_id,v_manager_id,'Production Delivery & Quality',
            'Deliver production targets safely, on schedule and within approved quality limits.',
            pp.start_date,pp.end_date,100.00,0.00,'in_progress','pending',v_manager_id,v_manager_id,NOW(),NOW()
        FROM hrms_performance_periods pp WHERE pp.id=v_period_id;
        SET v_kra_id=LAST_INSERT_ID();
    END IF;

    INSERT INTO hrms_performance_kpis
        (brand_id,kra_id,title,description,target_text,progress_mode,weight,employee_progress,
         status,verification_status,due_date,created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,v_kra_id,'Monthly production target achievement',
           'Maintain monthly production target achievement above 95%.','Above 95%','percentage',40.00,0.00,
           'not_started','pending',pp.end_date,v_manager_id,v_manager_id,NOW(),NOW()
    FROM hrms_performance_periods pp
    WHERE pp.id=v_period_id AND NOT EXISTS (
        SELECT 1 FROM hrms_performance_kpis k
        WHERE k.brand_id=v_brand_id AND k.kra_id=v_kra_id AND k.title='Monthly production target achievement'
    );

    INSERT INTO hrms_performance_kpis
        (brand_id,kra_id,title,description,target_text,progress_mode,weight,employee_progress,
         status,verification_status,due_date,created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,v_kra_id,'Rejection and rework control',
           'Keep rejection and rework within the approved production limit.','Within approved limit','percentage',35.00,0.00,
           'not_started','pending',pp.end_date,v_manager_id,v_manager_id,NOW(),NOW()
    FROM hrms_performance_periods pp
    WHERE pp.id=v_period_id AND NOT EXISTS (
        SELECT 1 FROM hrms_performance_kpis k
        WHERE k.brand_id=v_brand_id AND k.kra_id=v_kra_id AND k.title='Rejection and rework control'
    );

    INSERT INTO hrms_performance_kpis
        (brand_id,kra_id,title,description,target_text,progress_mode,weight,employee_progress,
         status,verification_status,due_date,created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,v_kra_id,'Production reporting timeliness',
           'Complete assigned production reports on schedule.','100% on schedule','percentage',25.00,0.00,
           'not_started','pending',pp.end_date,v_manager_id,v_manager_id,NOW(),NOW()
    FROM hrms_performance_periods pp
    WHERE pp.id=v_period_id AND NOT EXISTS (
        SELECT 1 FROM hrms_performance_kpis k
        WHERE k.brand_id=v_brand_id AND k.kra_id=v_kra_id AND k.title='Production reporting timeliness'
    );

    COMMIT;

    SELECT 'EXECUTED' AS status,v_fixture_count AS confirmed_fixtures_removed,
           v_subject_id AS appraisal_subject_id,v_manager_id AS reporting_manager_id,
           v_hod_id AS hod_id,v_framework_id AS framework_id,v_period_id AS performance_period_id;
END$$
DELIMITER ;

CALL pms_demo_organization_cleanup_seed();
DROP PROCEDURE IF EXISTS pms_demo_organization_cleanup_seed;

-- ---------------------------------------------------------------------------
-- POST-CHECKS (read-only; return current state whether or not enabled)
-- ---------------------------------------------------------------------------
SELECT
    COUNT(*) AS confirmed_fixture_rows_remaining
FROM hrms_users
WHERE brand_id=1
  AND employee_code IN (
      'EXITV2_20260801102254_3727_PRIMARY',
      'EXITV2_20260801102254_3727_RECIPIENT',
      'EXITV2_20260801102254_3727_APPROVER',
      'EXITV2_20260801103534_8546_PRIMARY',
      'EXITV2_20260801103534_8546_RECIPIENT',
      'EXITV2_20260801103534_8546_APPROVER'
  );

SELECT
    u.employee_code,
    u.display_name AS employee,
    d.department_name AS department,
    des.designation_name AS designation,
    manager_u.display_name AS reporting_manager,
    hod_u.display_name AS hod,
    IF(u.can_login=1 AND COALESCE(u.factor_user_id,u.external_user_id)>0,'Enabled','No login') AS login_access,
    CASE WHEN fa.id IS NULL THEN 'No' ELSE 'Yes' END AS appraisal_eligible
FROM hrms_users u
INNER JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
LEFT JOIN hrms_employee_job_assignments ja
    ON ja.brand_id=u.brand_id AND ja.user_id=u.id AND ja.status='active'
LEFT JOIN hrms_users manager_u ON manager_u.id=ja.reports_to_user_id AND manager_u.brand_id=u.brand_id
LEFT JOIN hrms_users hod_u ON hod_u.id=d.manager_user_id AND hod_u.brand_id=u.brand_id
LEFT JOIN hrms_performance_framework_applicability fa
    ON fa.brand_id=u.brand_id AND fa.employee_id=u.id AND fa.scope_type='selected_employee'
WHERE u.brand_id=1
  AND (u.employee_code LIKE 'PMS-DEMO-%' OR u.employee_code IN ('EMP002','EMP003','EMP004','EMP006','EMP007','TM-DEMO-SYNC-001','TM-DEMO-EXIT-001'))
ORDER BY d.department_name,des.designation_name,u.display_name;

SELECT
    subject_u.display_name AS subject_employee,
    manager_u.display_name AS reporting_manager,
    hod_u.display_name AS hod,
    (SELECT COUNT(*) FROM hrms_users peer_u
     WHERE peer_u.brand_id=subject_u.brand_id
       AND peer_u.department_id=subject_u.department_id
       AND peer_u.status='active'
       AND peer_u.id NOT IN (subject_u.id,manager_u.id,hod_u.id)) AS eligible_peer_count,
    (SELECT COUNT(*) FROM hrms_user_roles ur
     INNER JOIN hrms_roles r ON r.id=ur.role_id
     INNER JOIN hrms_users hr_u ON hr_u.id=ur.user_id AND hr_u.brand_id=ur.brand_id
     WHERE ur.brand_id=subject_u.brand_id AND hr_u.status='active' AND r.role_key IN ('hr','admin')) AS hr_verifier_pool,
    (SELECT COUNT(*) FROM hrms_performance_objectives o
     WHERE o.brand_id=subject_u.brand_id AND o.employee_id=subject_u.id) AS kra_count,
    (SELECT COUNT(*) FROM hrms_performance_kpis k
     INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
     WHERE o.brand_id=subject_u.brand_id AND o.employee_id=subject_u.id) AS kpi_count,
    (SELECT COUNT(*) FROM hrms_daily_attendance da
     INNER JOIN hrms_performance_periods pp ON pp.brand_id=da.brand_id AND pp.status='active'
     WHERE da.brand_id=subject_u.brand_id AND da.user_id=subject_u.id
       AND da.attendance_date BETWEEN pp.start_date AND pp.end_date) AS attendance_rows_in_active_period
FROM hrms_users subject_u
INNER JOIN hrms_employee_position_assignments subject_pa
    ON subject_pa.brand_id=subject_u.brand_id AND subject_pa.employee_id=subject_u.id
   AND subject_pa.status='active' AND subject_pa.is_primary=1
INNER JOIN hrms_positions subject_pos
    ON subject_pos.id=subject_pa.position_id AND subject_pos.brand_id=subject_pa.brand_id
INNER JOIN hrms_employee_position_assignments manager_pa
    ON manager_pa.brand_id=subject_pa.brand_id AND manager_pa.position_id=subject_pos.reports_to_position_id
   AND manager_pa.status='active' AND manager_pa.is_primary=1
INNER JOIN hrms_users manager_u ON manager_u.id=manager_pa.employee_id AND manager_u.brand_id=subject_u.brand_id
INNER JOIN hrms_departments d ON d.id=subject_u.department_id AND d.brand_id=subject_u.brand_id
INNER JOIN hrms_users hod_u ON hod_u.id=d.manager_user_id AND hod_u.brand_id=subject_u.brand_id
WHERE subject_u.brand_id=1 AND subject_u.employee_code='TM-DEMO-SYNC-001'
LIMIT 1;

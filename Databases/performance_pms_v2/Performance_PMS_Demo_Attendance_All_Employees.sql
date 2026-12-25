-- Performance PMS local UAT attendance data
-- Scope: brand 1, all active employee/contractor HRMS users, missing weekdays only.
-- Existing attendance rows are never changed. Keep disabled in deployable copies.

SET @PMS_DEMO_ATTENDANCE_ENABLE := 0;
SET @PMS_DEMO_ATTENDANCE_BRAND_ID := 1;
SET @PMS_DEMO_ATTENDANCE_FROM := DATE('2026-09-01');
SET @PMS_DEMO_ATTENDANCE_TO := DATE('2026-09-25');

SELECT
    'PRECHECK' AS phase,
    COUNT(*) AS active_employees,
    SUM(CASE WHEN coverage.attendance_rows > 0 THEN 1 ELSE 0 END) AS employees_with_attendance,
    SUM(CASE WHEN coverage.attendance_rows = 0 THEN 1 ELSE 0 END) AS employees_without_attendance
FROM (
    SELECT u.id,COUNT(da.id) AS attendance_rows
    FROM hrms_db.hrms_users u
    LEFT JOIN hrms_db.hrms_daily_attendance da
      ON da.brand_id=u.brand_id
     AND da.user_id=u.id
     AND da.attendance_date BETWEEN @PMS_DEMO_ATTENDANCE_FROM AND @PMS_DEMO_ATTENDANCE_TO
    WHERE u.brand_id=@PMS_DEMO_ATTENDANCE_BRAND_ID
      AND u.status='active'
      AND u.user_type IN ('employee','contractor')
    GROUP BY u.id
) coverage;

DROP PROCEDURE IF EXISTS hrms_db.pms_seed_demo_attendance_all_employees;
DELIMITER $$
CREATE PROCEDURE hrms_db.pms_seed_demo_attendance_all_employees()
main: BEGIN
    DECLARE v_date DATE;
    DECLARE v_inserted INT DEFAULT 0;

    IF COALESCE(@PMS_DEMO_ATTENDANCE_ENABLE,0) <> 1 THEN
        SELECT 'SKIPPED' AS status,
               'Set @PMS_DEMO_ATTENDANCE_ENABLE := 1 only for reviewed local UAT execution.' AS message;
        LEAVE main;
    END IF;

    IF @PMS_DEMO_ATTENDANCE_FROM IS NULL
       OR @PMS_DEMO_ATTENDANCE_TO IS NULL
       OR @PMS_DEMO_ATTENDANCE_TO < @PMS_DEMO_ATTENDANCE_FROM
       OR DATEDIFF(@PMS_DEMO_ATTENDANCE_TO,@PMS_DEMO_ATTENDANCE_FROM) > 62 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Unsafe PMS demo attendance date range.';
    END IF;

    START TRANSACTION;
    DROP TEMPORARY TABLE IF EXISTS tmp_pms_demo_attendance_dates;
    CREATE TEMPORARY TABLE tmp_pms_demo_attendance_dates (
        attendance_date DATE NOT NULL PRIMARY KEY
    ) ENGINE=MEMORY;

    SET v_date=@PMS_DEMO_ATTENDANCE_FROM;
    WHILE v_date<=@PMS_DEMO_ATTENDANCE_TO DO
        IF WEEKDAY(v_date)<5 THEN
            INSERT IGNORE INTO tmp_pms_demo_attendance_dates(attendance_date) VALUES(v_date);
        END IF;
        SET v_date=DATE_ADD(v_date,INTERVAL 1 DAY);
    END WHILE;

    INSERT INTO hrms_db.hrms_daily_attendance
        (brand_id,branch_id,user_id,department_id,designation_id,
         attendance_date,scheduled_start_time,scheduled_end_time,
         check_in_at,check_out_at,work_minutes,late_minutes,early_leave_minutes,overtime_minutes,
         status,approval_status,source,attendance_source_key,is_manual,is_correction_applied,
         manual_reason,notes,created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT
        u.brand_id,u.branch_id,u.id,u.department_id,u.designation_id,
        dates.attendance_date,'09:00:00','18:00:00',
        CASE
            WHEN MOD(u.id+DAY(dates.attendance_date),17)=0 THEN NULL
            WHEN MOD(u.id+DAY(dates.attendance_date),11)=0 THEN TIMESTAMP(dates.attendance_date,'09:20:00')
            ELSE TIMESTAMP(dates.attendance_date,'09:00:00')
        END,
        CASE WHEN MOD(u.id+DAY(dates.attendance_date),17)=0 THEN NULL ELSE TIMESTAMP(dates.attendance_date,'18:00:00') END,
        CASE
            WHEN MOD(u.id+DAY(dates.attendance_date),17)=0 THEN 0
            WHEN MOD(u.id+DAY(dates.attendance_date),11)=0 THEN 520
            ELSE 540
        END,
        CASE WHEN MOD(u.id+DAY(dates.attendance_date),11)=0 AND MOD(u.id+DAY(dates.attendance_date),17)<>0 THEN 20 ELSE 0 END,
        0,0,
        CASE
            WHEN MOD(u.id+DAY(dates.attendance_date),17)=0 THEN 'on_leave'
            WHEN MOD(u.id+DAY(dates.attendance_date),11)=0 THEN 'late'
            ELSE 'present'
        END,
        'confirmed','manual','pms_uat_demo',1,0,
        'Local PMS UAT demo attendance authorized for workflow testing.',
        'Guarded PMS UAT seed. Existing daily attendance was preserved.',
        1,1,NOW(),NOW()
    FROM hrms_db.hrms_users u
    CROSS JOIN tmp_pms_demo_attendance_dates dates
    WHERE u.brand_id=@PMS_DEMO_ATTENDANCE_BRAND_ID
      AND u.status='active'
      AND u.user_type IN ('employee','contractor')
      AND NOT EXISTS (
          SELECT 1
          FROM hrms_db.hrms_daily_attendance existing
          WHERE existing.brand_id=u.brand_id
            AND existing.user_id=u.id
            AND existing.attendance_date=dates.attendance_date
      );

    SET v_inserted=ROW_COUNT();
    COMMIT;
    SELECT 'EXECUTED' AS status,v_inserted AS inserted_rows,
           'Existing attendance rows were not changed.' AS message;
END$$
DELIMITER ;

CALL hrms_db.pms_seed_demo_attendance_all_employees();
DROP PROCEDURE IF EXISTS hrms_db.pms_seed_demo_attendance_all_employees;

SELECT
    'POSTCHECK' AS phase,
    COUNT(DISTINCT u.id) AS active_employees,
    COUNT(DISTINCT CASE WHEN da.id IS NOT NULL THEN u.id END) AS employees_with_demo_rows,
    COUNT(da.id) AS demo_rows
FROM hrms_db.hrms_users u
LEFT JOIN hrms_db.hrms_daily_attendance da
  ON da.brand_id=u.brand_id
 AND da.user_id=u.id
 AND da.attendance_source_key='pms_uat_demo'
 AND da.attendance_date BETWEEN @PMS_DEMO_ATTENDANCE_FROM AND @PMS_DEMO_ATTENDANCE_TO
WHERE u.brand_id=@PMS_DEMO_ATTENDANCE_BRAND_ID
  AND u.status='active'
  AND u.user_type IN ('employee','contractor');

SELECT u.id,u.display_name,COUNT(da.id) AS demo_rows,
       MIN(da.attendance_date) AS first_demo_date,MAX(da.attendance_date) AS last_demo_date
FROM hrms_db.hrms_users u
LEFT JOIN hrms_db.hrms_daily_attendance da
  ON da.brand_id=u.brand_id
 AND da.user_id=u.id
 AND da.attendance_source_key='pms_uat_demo'
WHERE u.brand_id=@PMS_DEMO_ATTENDANCE_BRAND_ID
  AND u.id IN (1,41,54,94,3266,3267,3268)
GROUP BY u.id,u.display_name
ORDER BY u.id;

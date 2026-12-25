<?php
mysqli_report(MYSQLI_REPORT_OFF);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$r = $h->query("SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA='hrms_db'
                  AND TABLE_NAME IN ('hrms_org_units','hrms_departments','hrms_designations','hrms_positions','hrms_position_seats','hrms_employee_position_assignments')
                  AND COLUMN_TYPE LIKE 'enum%'
                ORDER BY TABLE_NAME, ORDINAL_POSITION");
while ($x = $r->fetch_assoc()) { echo $x['TABLE_NAME'] . '.' . $x['COLUMN_NAME'] . ' = ' . $x['COLUMN_TYPE'] . PHP_EOL; }

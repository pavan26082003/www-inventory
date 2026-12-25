<?php
mysqli_report(MYSQLI_REPORT_OFF);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');

echo "=== POSITION CAPACITY ===\n";
$r = $h->query("SELECT p.id, p.position_code, p.position_name, p.status, p.approved_headcount, ou.code, ou.name,
 (SELECT COUNT(*) FROM hrms_position_seats s WHERE s.position_id=p.id AND s.control_status IN ('active','future')) seats,
 (SELECT COUNT(*) FROM hrms_employee_position_assignments a WHERE a.position_id=p.id AND a.status='active' AND a.is_primary=1) filled
 FROM hrms_positions p
 LEFT JOIN hrms_org_units ou ON ou.id=p.org_unit_id
 WHERE p.brand_id=1 ORDER BY ou.code, p.position_code");
$totalA=0;$totalF=0;$totalS=0;
while ($x=$r->fetch_assoc()) {
  $a=(int)$x['approved_headcount']; $f=(int)$x['filled']; $s=(int)$x['seats'];
  $v=max(0,$s-$f);
  $totalA+=$a; $totalF+=$f; $totalS+=$s;
  printf("#%-3s %-22s @%-14s appr=%d seats=%d filled=%d vacant=%d %s\n",
    $x['id'],$x['position_code'],$x['code'],$a,$s,$f,$v,$x['status']);
}
echo "TOTALS approved=$totalA seats=$totalS filled=$totalF vacant=".($totalS-$totalF)."\n";

echo "\n=== WORKFORCE AUTHORITY ===\n";
$r=$h->query('SELECT * FROM hrms_workforce_authority WHERE brand_id=1');
while($x=$r->fetch_assoc()) print_r($x);

echo "\n=== HEADCOUNT PLANS ===\n";
$r=$h->query('SELECT id,department_id,designation_id,planned_headcount,required_headcount,status FROM hrms_headcount_plans WHERE brand_id=1');
while($x=$r->fetch_assoc()) print_r($x);

echo "\n=== ACTIVE ORG UNITS FOR DROPDOWNS ===\n";
$r=$h->query("SELECT id,code,name,unit_type,status FROM hrms_org_units WHERE brand_id=1 AND status='active' ORDER BY unit_type,code");
while($x=$r->fetch_assoc()) echo "#{$x['id']} {$x['unit_type']} {$x['code']} {$x['name']}\n";

echo "\n=== ACTIVE DESIGNATIONS ===\n";
$r=$h->query("SELECT id,designation_code,designation_name,department_id,status FROM hrms_designations WHERE brand_id=1 AND status='active' ORDER BY id");
while($x=$r->fetch_assoc()) echo "#{$x['id']} {$x['designation_code']} | {$x['designation_name']} dept={$x['department_id']}\n";

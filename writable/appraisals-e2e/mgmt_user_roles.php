<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$u=$m->query('SELECT id,display_name,user_type,email FROM hrms_users WHERE id=1')->fetch_assoc();
echo "user=".json_encode($u).PHP_EOL;
$roles=$m->query("SHOW TABLES LIKE 'hrms_%role%'");
while($t=$roles->fetch_array()) echo "table=".$t[0].PHP_EOL;
// common patterns
foreach (['hrms_user_roles','hrms_brand_user_roles','hrms_roles','erp_user_roles'] as $t) {
  $chk=$m->query("SHOW TABLES LIKE '$t'");
  if ($chk && $chk->num_rows) {
    $cols=$m->query("SHOW COLUMNS FROM $t");
    $c=[]; while($r=$cols->fetch_assoc()) $c[]=$r['Field'];
    echo "$t cols=".implode(',',$c).PHP_EOL;
  }
}

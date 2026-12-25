<?php
mysqli_report(MYSQLI_REPORT_OFF);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$f = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2');
$e = new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');

echo "=== factor client_id distribution for linked users ===\n";
$r = $h->query("SELECT factor_user_id FROM hrms_users WHERE brand_id=1 AND factor_user_id IS NOT NULL AND factor_user_id>0");
$ids = array();
while ($x = $r->fetch_assoc()) $ids[] = (int)$x['factor_user_id'];
if ($ids) {
    $in = implode(',', $ids);
    $r = $f->query("SELECT client_id, status, deleted, disable_login, COUNT(*) c FROM users WHERE id IN ({$in}) GROUP BY client_id, status, deleted, disable_login");
    while ($x = $r->fetch_assoc()) print_r($x);
}

echo "=== sample conflict 41/90/92/93/94 ===\n";
foreach (array(41,90,92,93,94,9,1) as $id) {
    $u = $h->query("SELECT id,user_type,display_name,work_email,mobile,factor_user_id,external_user_id,factor_verified_at,main_user_sync_status,status FROM hrms_users WHERE id={$id}")->fetch_assoc();
    if (!$u) { echo "HRMS {$id} missing\n"; continue; }
    print_r($u);
    $fid = (int)$u['factor_user_id'];
    if ($fid > 0) {
        $fu = $f->query("SELECT id,first_name,last_name,email,phone,status,deleted,disable_login,client_id FROM users WHERE id={$fid}")->fetch_assoc();
        echo "FACTOR: "; print_r($fu);
    }
    $eid = (int)$u['external_user_id'];
    if ($eid > 0) {
        $eu = $e->query("SELECT id,external_user_id,email,display_name,status,identity_source FROM erp_users WHERE id={$eid}")->fetch_assoc();
        echo "ERP: "; print_r($eu);
        $bm = $e->query("SELECT id,brand_id,user_id,member_type,member_status FROM erp_brand_members WHERE user_id={$eid} AND brand_id=1 LIMIT 1")->fetch_assoc();
        echo "BRAND_MEMBER: "; print_r($bm ?: array('none'=>1));
    }
    echo "----\n";
}

echo "=== factor clients table? ===\n";
$r = $f->query("SHOW TABLES LIKE '%client%'");
while ($x = $r->fetch_array()) echo $x[0]."\n";

<?php
require_once dirname(__DIR__) . '/config/auth.php';
header('Content-Type: application/json; charset=utf-8');
startAttendanceSession();
if (empty($_SESSION['admin_id'])) {
    echo json_encode(['success'=>true,'authenticated'=>false]);
    exit;
}
echo json_encode([
    'success'=>true,
    'authenticated'=>true,
    'admin'=>[
        'id'=>(int)$_SESSION['admin_id'],
        'email'=>$_SESSION['admin_email'] ?? '',
        'display_name'=>$_SESSION['admin_name'] ?? '',
        'user_type'=>$_SESSION['admin_role'] ?? ''
    ]
]);

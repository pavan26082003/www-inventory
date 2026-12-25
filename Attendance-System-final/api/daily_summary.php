<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/AttendanceModel.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();
$userId=(int)($_GET['employee_id'] ?? 0);
$date=$_GET['date'] ?? date('Y-m-d');
$model=new AttendanceModel();
try {
  if($userId<=0) throw new InvalidArgumentException('employee_id is required.');
  echo json_encode(['success'=>true,'data'=>$model->getDailySummary($userId,$date)]);
} catch(Throwable $e){http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
finally{$model->close();}

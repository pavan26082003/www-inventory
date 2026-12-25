<?php
require_once dirname(__DIR__) . '/Models/AdminAuth.php';
AdminAuth::logout();
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success'=>true,'message'=>'Logged out successfully.']);

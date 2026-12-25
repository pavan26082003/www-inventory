<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/AttendanceModel.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();

$model = new AttendanceModel();
try {
    echo json_encode([
        'success' => true,
        'message' => 'Recognition logs retrieved successfully.',
        'data' => [
            'records' => $model->getRecognitionLogs($_GET)
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
} finally {
    $model->close();
}

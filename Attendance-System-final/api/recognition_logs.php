<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/AttendanceModel.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();

$model = new AttendanceModel();
try {
    $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    $requestedPageSize = filter_var($_GET['per_page'] ?? 25, FILTER_VALIDATE_INT);
    $perPage = min(100, max(1, $requestedPageSize === false ? 25 : $requestedPageSize));
    $total = $model->countRecognitionLogs($_GET);
    $totalPages = (int)ceil($total / $perPage);
    $page = min(max(1, $requestedPage === false ? 1 : $requestedPage), max(1, $totalPages));
    $offset = ($page - 1) * $perPage;
    $records = $model->getRecognitionLogs($_GET, $perPage, $offset);

    echo json_encode([
        'success' => true,
        'message' => 'Recognition logs retrieved successfully.',
        'data' => [
            'records' => $records,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_more' => $page < $totalPages,
            ],
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
} finally {
    $model->close();
}

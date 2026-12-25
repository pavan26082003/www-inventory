<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/AttendanceModel.php';
require_once dirname(__DIR__) . '/Models/FaceModel.php';
header('Content-Type: application/json; charset=utf-8');
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    requireOwner();
}

$model = new AttendanceModel();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $filters = $_GET;
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $requestedPageSize = filter_var($_GET['per_page'] ?? 25, FILTER_VALIDATE_INT);
        $perPage = min(100, max(1, $requestedPageSize === false ? 25 : $requestedPageSize));
        $total = $model->countAttendance($filters);
        $totalAllEvents = $model->countAllAttendanceEvents();
        $totalPages = (int)ceil($total / $perPage);
        $page = min(max(1, $requestedPage === false ? 1 : $requestedPage), max(1, $totalPages));
        $offset = ($page - 1) * $perPage;
        $rows = $model->getAttendance($filters, $perPage, $offset);
        $grouped = [];
        foreach ($rows as $row) {
            $uid = (int)$row['user_id'];
            $date = $row['event_date'];
            if (!isset($grouped[$uid])) {
                $grouped[$uid] = [
                    'employee' => [
                        'id'=>$uid,
                        'employee_code'=>$row['employee_code'],
                        'name'=>$row['name'],
                        'email'=>$row['email'],
                        'phone'=>$row['phone'],
                        'department'=>$row['department'],
                        'designation'=>$row['designation'],
                        'brand'=>$row['user_brand'], 'branch'=>$row['user_branch'],
                        'brand_id'=>$row['user_brand_id'], 'branch_id'=>$row['user_branch_id'],
                        'status'=>$row['employee_status'],
                    ],
                    'attendance'=>[]
                ];
            }
            if (!isset($grouped[$uid]['attendance'][$date])) {
                $grouped[$uid]['attendance'][$date] = ['date'=>$date,'events'=>[]];
            }
            $event = [
                'id'=>(int)$row['id'],
                'source_event_uid'=>$row['source_event_uid'],
                'batch_uid'=>$row['batch_uid'],
                'brand'=>$row['user_brand'], 'branch'=>$row['user_branch'],
                'brand_id'=>$row['user_brand_id'], 'branch_id'=>$row['user_branch_id'],
                'device_uid'=>$row['device_uid'],
                'device_user_code'=>$row['device_user_code'],
                'timezone'=>$row['timezone'],
                'event_at'=>$row['event_at'],
                'event_type'=>$row['event_type'],
                'verification_method'=>$row['verification_method'],
                'confidence'=>$row['confidence'],
                'latitude'=>$row['latitude'],
                'longitude'=>$row['longitude'],
                'location_name'=>$row['location_name'],
                'event_status'=>$row['event_status'],
                'hrms_import_status'=>$row['hrms_import_status'],
                'hrms_synced_at'=>$row['hrms_synced_at'],
                'hrms_error_message'=>$row['hrms_error_message'],
                'created_at'=>$row['created_at'],
                'updated_at'=>$row['updated_at']
            ];
            $grouped[$uid]['attendance'][$date]['events'][] = $event;
        }
        $records = [];
        foreach ($grouped as $g) {
            $g['attendance'] = array_values($g['attendance']);
            $records[] = $g;
        }
        echo json_encode([
            'success'=>true,
            'message'=>'Attendance records retrieved successfully.',
            'data'=>[
                'records'=>$records,
                'pagination'=>[
                    'page'=>$page,
                    'per_page'=>$perPage,
                    'total'=>$total,
                    'total_all'=>$totalAllEvents,
                    'total_pages'=>$totalPages,
                    'has_more'=>$page < $totalPages,
                ],
            ],
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $descriptor = $input['descriptor'] ?? null;
        $imageData = $input['image_data'] ?? null;
        $latitude = isset($input['latitude']) && $input['latitude'] !== '' ? (float)$input['latitude'] : null;
        $longitude = isset($input['longitude']) && $input['longitude'] !== '' ? (float)$input['longitude'] : null;
        $locationName = isset($input['location_name']) ? trim((string)$input['location_name']) : null;

        if (!is_array($descriptor) || count($descriptor) !== 128) {
            throw new InvalidArgumentException('Valid face descriptor is required.');
        }

        $face = new FaceModel();
        $verification = $face->verifyFace($descriptor);
        if (!$verification['success']) throw new RuntimeException($verification['message']);
        if (!$verification['verified'] || empty($verification['best_match'])) {
            echo json_encode([
                'success'=>true,
                'verified'=>false,
                'message'=>'Face not recognized.',
                'best_match'=>$verification['best_match'],
                'best_similarity'=>$verification['best_similarity'],
                'threshold'=>$verification['threshold']
            ]);
            exit;
        }

        $match = $verification['best_match'];
        $model->enrichLatestRecognitionLog((int)$match['user_id'], $latitude, $longitude, $locationName, $imageData, 'attendance');
        $result = $model->recordFaceEvent((int)$match['user_id'], (float)$verification['best_similarity'], $latitude, $longitude, $locationName, $imageData);
        $result['verified'] = true;
        $result['employee'] = $match;
        $result['similarity'] = (float)$verification['best_similarity'];
        echo json_encode($result);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method not allowed.']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
} finally {
    $model->close();
}

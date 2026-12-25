<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/EmployeeModel.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'], true)) {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method not allowed.']);
    exit;
}

$model = null;
try {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $model = new EmployeeModel();

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $userId = (int)($input['user_id'] ?? 0);
        if ($userId <= 0) throw new InvalidArgumentException('Valid user_id is required.');
        echo json_encode($model->deleteFaceData($userId));
    } else {
        $userId = (int)($input['user_id'] ?? 0);
        $descriptor = $input['descriptor'] ?? null;
        $imageData = $input['image_data'] ?? null;
        $confidence = (float)($input['confidence'] ?? 0.95);
        if ($userId <= 0 || !is_array($descriptor)) throw new InvalidArgumentException('User and face descriptor are required.');

        // Store image_data as pure Base64 in face_data.
        // Accept both a raw Base64 string and a browser data URL such as
        // data:image/jpeg;base64,.... The data URL prefix is removed before storage.
        if ($imageData !== null && $imageData !== '') {
            $imageData = trim((string)$imageData);
            if (strpos($imageData, ',') !== false && preg_match('/^data:image\/[^;]+;base64,/i', $imageData)) {
                $imageData = substr($imageData, strpos($imageData, ',') + 1);
            }
            $imageData = preg_replace('/\s+/', '', $imageData);
            if ($imageData === '' || base64_decode($imageData, true) === false) {
                throw new InvalidArgumentException('Invalid Base64 face image.');
            }
        } else {
            $imageData = null;
        }

        $result = $model->registerOrUpdateFace($userId, $descriptor, $imageData, $confidence, true);
        echo json_encode($result);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
} finally {
    if ($model instanceof EmployeeModel) $model->close();
}

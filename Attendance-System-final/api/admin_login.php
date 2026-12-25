<?php
header('Content-Type: application/json; charset=utf-8');

try {
    require_once dirname(__DIR__) . '/Models/AdminAuth.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success'=>false,'message'=>'Method not allowed.']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $email = trim((string)($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($email === '' || $password === '') {
        http_response_code(422);
        echo json_encode(['success'=>false,'message'=>'Email and password are required.']);
        exit;
    }

    echo json_encode(AdminAuth::login($email, $password));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Attendance database/login service error.',
        'error' => $e->getMessage()
    ]);
}

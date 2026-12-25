<?php
// Enable CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Read JSON input
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// Log input for debugging
file_put_contents("debug_log.txt", "RAW INPUT:\n" . $raw . "\n\n", FILE_APPEND);

// Get action
$action = $_GET['action'] ?? '';

function responseError($desc) {
    echo json_encode(['status' => 'error', 'description' => $desc]);
    exit;
}

function responseSuccess($desc) {
    echo json_encode(['status' => 'success', 'description' => $desc]);
    exit;
}

// --- SEND OTP ---
if ($action === 'send_otp') {
    if (empty($data['email'])) {
        responseError('Email is required');
    }

    $postData = ['email' => $data['email']];
    $url = "https://efactor.tech/v8/serverapi.php?action=server_auth"; // EFECTOR endpoint for send OTP

// --- VERIFY OTP ---
} elseif ($action === 'verify_otp') {
    if (empty($data['email']) || empty($data['otp'])) {
        responseError('Email and OTP are required');
    }

    $postData = [
        'email' => $data['email'],
        'verification_code' => $data['otp'] // EFECTOR expects verification_code
    ];
    $url = "https://efactor.tech/v8/serverapi.php?action=user_verify"; // EFECTOR endpoint for verify OTP

} else {
    responseError('Invalid action');
}

// JSON encode data
$jsonData = json_encode($postData);

// Initialize cURL
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($jsonData)
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

// Execute cURL
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

// Log response
file_put_contents("debug_log.txt", "CURL RESPONSE:\n" . $response . "\nHTTP CODE: " . $httpCode . "\nCURL ERROR: " . $curlErr . "\n\n", FILE_APPEND);

// Respond
if ($curlErr || !$response || $httpCode != 200) {
    responseError('Server call failed: ' . $curlErr);
}

echo $response;
?>

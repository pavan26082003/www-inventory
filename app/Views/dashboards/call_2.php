<?php
// CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$action = $_GET['action'] ?? '';

if ($action === 'send_otp') {
    if (empty($data['email'])) {
        echo json_encode(['status' => 'error', 'description' => 'Email required']);
        exit;
    }

    $payload = [
        "email"      => $data['email'],
        "ip_address" => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        "mobile"     => "9999999999",   // dummy mobile
        "name"       => "Test User"     // dummy name
    ];

    $url = "https://efactor.tech/v8/serverapi.php?action=server_auth";

} elseif ($action === 'verify_otp') {
    if (empty($data['email']) || empty($data['verification_code'])) {
        echo json_encode(['status' => 'error', 'description' => 'Invalid verify input']);
        exit;
    }

    $payload = [
        "email"              => $data['email'],
        "verification_code"  => $data['verification_code']
    ];

    $url = "https://efactor.tech/v8/serverapi.php?action=server_verify";

} else {
    echo json_encode(['status' => 'error', 'description' => 'Invalid action']);
    exit;
}

// Forward request to Efactor API
$jsonData = json_encode($payload);
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($jsonData)
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

// Send proper response to frontend
header('Content-Type: application/json');
if ($curlErr || !$response || $httpCode != 200) {
    echo json_encode(['status' => 'error', 'description' => 'Server call failed', 'curl_error'=>$curlErr]);
    exit;
}

$respData = json_decode($response, true);
if (!$respData) {
    echo json_encode(['status'=>'error','description'=>'Invalid API response']);
    exit;
}


$respStatus = strtolower($respData['status'] ?? '');
if($respStatus === 'success' || (isset($respData['success']) && $respData['success'] === true)) {
    echo json_encode([
        'status' => 'success',
        'description' => $respData['description'] ?? 'OTP process successful'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'description' => $respData['description'] ?? 'Unknown error'
    ]);
}
// ?>
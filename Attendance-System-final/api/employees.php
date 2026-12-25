<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/EmployeeModel.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();

$model = new EmployeeModel();
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $userId = (int)($_GET['user_id'] ?? 0);
        if ($userId > 0) {
            $employee = $model->getById($userId);
            if (!$employee) {
                http_response_code(404);
                echo json_encode(['success'=>false,'message'=>'Employee not found.']);
                exit;
            }
            echo json_encode(['success'=>true,'employee'=>$employee]);
            exit;
        }
        $q = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        echo json_encode(['success'=>true,'employees'=>$model->listEmployees($q)]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $created = $model->createEmployee($input);
        echo json_encode(['success'=>true,'message'=>'Employee created successfully.','user_id'=>$created['id'],'employee_code'=>$created['employee_code'],'employee'=>$model->getById($created['id'])]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $userId = (int)($input['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new InvalidArgumentException('Valid employee user_id is required.');
        }
        $updated = $model->updateEmployee($userId, $input);
        echo json_encode(['success'=>true,'message'=>'Employee details updated successfully.','employee'=>$updated]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method not allowed.']);
} catch (EmployeeCodeConflictException $e) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'warning' => true,
        'message' => $e->getMessage(),
        'error' => [
            'code' => 'EMPLOYEE_CODE_ALREADY_EXISTS',
            'existing_employee' => $e->getExistingEmployee(),
        ],
    ]);
} catch (ExternalUserIdConflictException $e) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'warning' => true,
        'message' => $e->getMessage(),
        'error' => [
            'code' => 'EFACTOR_ID_ALREADY_EXISTS',
            'existing_employee' => $e->getExistingEmployee(),
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
} finally {
    $model->close();
}

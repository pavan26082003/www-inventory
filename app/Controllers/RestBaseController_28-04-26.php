<?php
declare(strict_types=1);

namespace App\Controllers;

use Config\RestDatabase;
use Throwable;

abstract class RestBaseController extends Security_Controller
{
    protected \mysqli $restDb;
    protected string $brandId = '00000000-0000-0000-0000-000000000001';
    protected string $branchId = '00000000-0000-0000-0000-000000000101';
    protected string $userId = '00000000-0000-0000-0000-000000001003';

    public function __construct()
    {
        parent::__construct(true);

        date_default_timezone_set('Asia/Kolkata');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->restDb = RestDatabase::connect();

        $this->brandId  = $this->resolveId('brand_id', 'rest_brand_id', $this->brandId);
        $this->branchId = $this->resolveId('branch_id', 'rest_branch_id', $this->branchId);
        $this->userId   = $this->resolveId('user_id', 'rest_user_id', $this->userId);

        $_SESSION['rest_brand_id']  = $this->brandId;
        $_SESSION['rest_branch_id'] = $this->branchId;
        $_SESSION['rest_user_id']   = $this->userId;
    }

    protected function resolveId(string $queryKey, string $sessionKey, string $default): string
    {
        $queryValue = $_GET[$queryKey] ?? null;
        if (is_string($queryValue)) {
            $queryValue = strtolower(trim($queryValue));
            if ($this->isValidEntityId($queryValue)) {
                return $queryValue;
            }
        }

        $sessionValue = $_SESSION[$sessionKey] ?? null;
        if (is_string($sessionValue)) {
            $sessionValue = strtolower(trim($sessionValue));
            if ($this->isValidEntityId($sessionValue)) {
                return $sessionValue;
            }
        }

        return strtolower($default);
    }

    protected function isValidEntityId(?string $value): bool
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return false;
        }

        return preg_match('/^[a-f0-9]{32}$/i', $value) === 1
            || preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $value) === 1;
    }

    protected function renderView(string $viewPath, array $data = []): void
    {
        if (!is_file($viewPath)) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Restaurant view file not found.';
            exit;
        }

        extract($data, EXTR_SKIP);
        require $viewPath;
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function requestData(): array
    {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        return $_POST ?: [];
    }

    protected function safeApi(callable $callback): void
    {
        try {
            $result = $callback();

            $this->json([
                'ok' => true,
                'data' => $result,
            ]);
        } catch (Throwable $e) {
            $this->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}

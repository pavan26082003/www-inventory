<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

class AdminAuth
{
    /**
     * Login against attendance_db.users.
     * Only active owner/admin users are allowed to enable the kiosk.
     * Password storage follows the current project requirement: plaintext in the users.password column.
     */
    public static function login(string $email, string $password): array
    {
        startAttendanceSession();
        $conn = getDBConnection();

        $stmt = $conn->prepare(
            "SELECT id, employee_code, name, display_name, email, password, user_type, status, brand, branch, brand_id, branch_id
             FROM users
             WHERE email = ? AND user_type IN ('owner','admin')
             LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $conn->close();

        if (!$user || $user['status'] !== 'active' || !is_string($user['password']) || !hash_equals($user['password'], $password)) {
            return ['success' => false, 'message' => 'Invalid owner/administrator credentials.'];
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$user['id'];
        $_SESSION['admin_email'] = (string)$user['email'];
        $_SESSION['admin_name'] = (string)($user['display_name'] ?: $user['name']);
        $_SESSION['admin_role'] = (string)$user['user_type'];
        $_SESSION['admin_employee_code'] = (string)($user['employee_code'] ?? '');
        $_SESSION['admin_brand_id'] = (string)($user['brand_id'] ?? '');
        $_SESSION['admin_branch_id'] = (string)($user['branch_id'] ?? '');
        $_SESSION['admin_brand'] = (string)($user['brand'] ?? '');
        $_SESSION['admin_branch'] = (string)($user['branch'] ?? '');

        return [
            'success' => true,
            'message' => 'Login successful.',
            'admin' => [
                'id' => (int)$user['id'],
                'employee_code' => $user['employee_code'],
                'email' => $user['email'],
                'display_name' => $user['display_name'] ?: $user['name'],
                'user_type' => $user['user_type'],
                'brand_id' => (string)$user['brand_id'],
                'branch_id' => (string)$user['branch_id'],
                'brand' => (string)$user['brand'],
                'branch' => (string)$user['branch'],
            ]
        ];
    }

    public static function logout(): void
    {
        startAttendanceSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}

<?php

function startAttendanceSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function requireAdmin(): void
{
    startAttendanceSession();
    if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner', 'admin'], true)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Owner/administrator login required.'
        ]);
        exit;
    }
}

function requireOwner(): void
{
    startAttendanceSession();
    if (empty($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? '') !== 'owner') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Owner access required for employee registration, user updates, face updates, and management.'
        ]);
        exit;
    }
}

function isOwner(): bool
{
    startAttendanceSession();
    return !empty($_SESSION['admin_id']) && ($_SESSION['admin_role'] ?? '') === 'owner';
}

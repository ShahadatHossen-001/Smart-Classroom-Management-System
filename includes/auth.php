<?php
/**
 * Authentication and Session Management Helpers
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'         => $_SESSION['user_id'],
        'name'       => $_SESSION['user_name'] ?? 'User',
        'email'      => $_SESSION['user_email'] ?? '',
        'role'       => $_SESSION['user_role'] ?? 'student',
        'department' => $_SESSION['user_department'] ?? '',
        'phone'      => $_SESSION['user_phone'] ?? ''
    ];
}

function get_dashboard_url($role) {
    switch ($role) {
        case 'admin':
            return BASE_URL . 'admin/index.php';
        case 'teacher':
            return BASE_URL . 'teacher/index.php';
        case 'student':
            return BASE_URL . 'student/index.php';
        case 'maintenance':
            return BASE_URL . 'maintenance/index.php';
        default:
            return BASE_URL . 'index.php';
    }
}

function require_login() {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please log in to access this page.';
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function require_role($allowed_roles) {
    require_login();
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    $currentRole = $_SESSION['user_role'] ?? '';
    if (!in_array($currentRole, $allowed_roles)) {
        $_SESSION['flash_error'] = 'Unauthorized access: You do not have permission to view that resource.';
        header('Location: ' . get_dashboard_url($currentRole));
        exit;
    }
}

function login_user($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_department'] = $user['department'] ?? '';
    $_SESSION['user_phone'] = $user['phone'] ?? '';
}

function logout_user() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

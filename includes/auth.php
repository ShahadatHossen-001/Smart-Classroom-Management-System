<?php
/**
 * Authentication and Session Management Helpers
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Ensures CR columns exist once per session when running on pre-existing databases.
 */
function ensure_cr_schema_ready(): void {
    if (!empty($_SESSION['cr_schema_verified'])) {
        return;
    }
    try {
        require_once __DIR__ . '/../database/init_db.php';
        $pdo = getDBConnection();
        ensureCRSchemaColumns($pdo);
        $_SESSION['cr_schema_verified'] = true;
    } catch (Throwable $e) {
        error_log('CR schema check warning: ' . $e->getMessage());
    }
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Fetches fresh user record (including live role and CR flags) once per request.
 */
function get_live_user_record($userId) {
    static $requestCache = [];
    $userId = (int)$userId;
    if ($userId <= 0) {
        return null;
    }
    if (isset($requestCache[$userId])) {
        return $requestCache[$userId];
    }

    ensure_cr_schema_ready();
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT id, name, email, role, department, phone, is_cr, cr_department, cr_batch, cr_semester, cr_section
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($row) {
        // Keep session synchronized with live database permissions
        $_SESSION['user_name'] = $row['name'];
        $_SESSION['user_email'] = $row['email'];
        $_SESSION['user_role'] = $row['role'];
        $_SESSION['user_department'] = $row['department'] ?? '';
        $_SESSION['user_phone'] = $row['phone'] ?? '';
        $_SESSION['user_is_cr'] = (int)($row['is_cr'] ?? 0);
        $_SESSION['user_cr_department'] = $row['cr_department'] ?? '';
        $_SESSION['user_cr_batch'] = $row['cr_batch'] ?? '';
        $_SESSION['user_cr_semester'] = $row['cr_semester'] ?? '';
        $_SESSION['user_cr_section'] = $row['cr_section'] ?? '';
    }

    $requestCache[$userId] = $row;
    return $row;
}

function current_user() {
    if (!is_logged_in()) {
        return null;
    }

    $live = get_live_user_record($_SESSION['user_id']);
    if ($live) {
        return [
            'id'            => (int)$live['id'],
            'name'          => $live['name'] ?? 'User',
            'email'         => $live['email'] ?? '',
            'role'          => $live['role'] ?? 'student',
            'department'    => $live['department'] ?? '',
            'phone'         => $live['phone'] ?? '',
            'is_cr'         => (int)($live['is_cr'] ?? 0),
            'cr_department' => $live['cr_department'] ?? '',
            'cr_batch'      => $live['cr_batch'] ?? '',
            'cr_semester'   => $live['cr_semester'] ?? '',
            'cr_section'    => $live['cr_section'] ?? '',
        ];
    }

    return [
        'id'            => $_SESSION['user_id'],
        'name'          => $_SESSION['user_name'] ?? 'User',
        'email'         => $_SESSION['user_email'] ?? '',
        'role'          => $_SESSION['user_role'] ?? 'student',
        'department'    => $_SESSION['user_department'] ?? '',
        'phone'         => $_SESSION['user_phone'] ?? '',
        'is_cr'         => (int)($_SESSION['user_is_cr'] ?? 0),
        'cr_department' => $_SESSION['user_cr_department'] ?? '',
        'cr_batch'      => $_SESSION['user_cr_batch'] ?? '',
        'cr_semester'   => $_SESSION['user_cr_semester'] ?? '',
        'cr_section'    => $_SESSION['user_cr_section'] ?? '',
    ];
}

/**
 * Server-side check: returns true only if current user is an active student with valid CR privileges.
 */
function is_cr_student($user = null): bool {
    if ($user === null) {
        $user = current_user();
    }
    if (!$user || ($user['role'] ?? '') !== 'student') {
        return false;
    }
    return (int)($user['is_cr'] ?? 0) === 1
        && !empty($user['cr_department'])
        && !empty($user['cr_batch'])
        && !empty($user['cr_semester'])
        && !empty($user['cr_section']);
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
    $user = current_user();
    $currentRole = $user['role'] ?? '';
    if (!in_array($currentRole, $allowed_roles, true)) {
        $_SESSION['flash_error'] = 'Unauthorized access: You do not have permission to view that resource.';
        header('Location: ' . get_dashboard_url($currentRole));
        exit;
    }
}

/**
 * Server-side enforcement: restricts route exclusively to assigned Class Representative (CR) students.
 */
function require_cr() {
    require_role('student');
    if (!is_cr_student()) {
        $_SESSION['flash_error'] = 'Access denied: Classroom booking and availability features are restricted to assigned Class Representatives (CR).';
        header('Location: ' . BASE_URL . 'student/index.php');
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
    $_SESSION['user_is_cr'] = (int)($user['is_cr'] ?? 0);
    $_SESSION['user_cr_department'] = $user['cr_department'] ?? '';
    $_SESSION['user_cr_batch'] = $user['cr_batch'] ?? '';
    $_SESSION['user_cr_semester'] = $user['cr_semester'] ?? '';
    $_SESSION['user_cr_section'] = $user['cr_section'] ?? '';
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

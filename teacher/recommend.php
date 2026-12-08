<?php
/**
 * Teacher Room Recommender Endpoint (Disabled - CR Only Policy)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$user = current_user();

if (is_cr_student($user)) {
    header('Location: ' . BASE_URL . 'student/recommend.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(403);
}

$_SESSION['flash_error'] = 'Smart Classroom Recommender is restricted exclusively to assigned Class Representatives (CRs).';
header('Location: ' . get_dashboard_url($user['role'] ?? 'teacher'));
exit;

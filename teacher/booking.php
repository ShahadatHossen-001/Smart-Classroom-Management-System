<?php
/**
 * Teacher Room Booking Endpoint (Disabled - CR Only Policy)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(403);
}

$_SESSION['flash_error'] = 'Classroom booking requests are restricted exclusively to assigned Class Representatives (CRs). Teachers can still view room availability and recommendations.';
header('Location: ' . get_dashboard_url($user['role'] ?? 'teacher'));
exit;

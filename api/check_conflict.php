<?php
/**
 * API: Dynamic Live Conflict Detection
 * Smart Classroom and Schedule Management System (SCSMS)
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = current_user();
$type = $_GET['type'] ?? 'schedule';

if ($type === 'booking') {
    if (!is_cr_student($user) && ($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden: Only assigned CRs can check classroom booking conflicts.']);
        exit;
    }
    $roomId = (int)($_GET['room_id'] ?? 0);
    $date = $_GET['date'] ?? '';
    $startTime = $_GET['start_time'] ?? '';
    $endTime = $_GET['end_time'] ?? '';
    $excludeId = !empty($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : null;

    if (!$roomId || !$date || !$startTime || !$endTime) {
        echo json_encode(['has_conflict' => false]);
        exit;
    }

    $res = check_booking_conflict($roomId, $date, $startTime, $endTime, $excludeId);
    echo json_encode($res);
    exit;
} else {
    $roomId = (int)($_GET['classroom_id'] ?? 0);
    $teacherId = (int)($_GET['teacher_id'] ?? 0);
    $sectionId = (int)($_GET['section_id'] ?? 0);
    $day = $_GET['day'] ?? '';
    $startTime = $_GET['start_time'] ?? '';
    $endTime = $_GET['end_time'] ?? '';
    $excludeId = !empty($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : null;

    if (!$roomId || !$teacherId || !$sectionId || !$day || !$startTime || !$endTime) {
        echo json_encode(['has_conflict' => false]);
        exit;
    }

    $res = check_schedule_conflict($roomId, $teacherId, $sectionId, $day, $startTime, $endTime, $excludeId);
    echo json_encode($res);
    exit;
}

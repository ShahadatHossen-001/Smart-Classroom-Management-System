<?php
/**
 * API: Real-time Classroom Availability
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
if (($user['role'] ?? '') === 'student' && !is_cr_student($user)) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Classroom availability is restricted to assigned CRs, teachers, and administrators.']);
    exit;
}

$day = $_GET['day'] ?? date('l');
$date = $_GET['date'] ?? date('Y-m-d');
$startTime = $_GET['start_time'] ?? date('H:00');
$endTime = $_GET['end_time'] ?? date('H:00', strtotime('+1 hour'));
$roomId = !empty($_GET['room_id']) ? (int)$_GET['room_id'] : null;

$pdo = getDBConnection();

if ($roomId) {
    $res = get_room_availability($roomId, $day, $startTime, $endTime, $date);
    echo json_encode(['success' => true, 'room_id' => $roomId, 'availability' => $res]);
} else {
    $rooms = $pdo->query("SELECT id, room_number, building, capacity, status FROM classrooms ORDER BY room_number ASC")->fetchAll();
    $list = [];
    foreach ($rooms as $r) {
        $r['availability'] = get_room_availability($r['id'], $day, $startTime, $endTime, $date);
        $list[] = $r;
    }
    echo json_encode(['success' => true, 'data' => $list]);
}

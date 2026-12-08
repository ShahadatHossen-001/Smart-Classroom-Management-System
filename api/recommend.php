<?php
/**
 * API: Smart Room Recommendation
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
if (!is_cr_student($user) && ($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Room recommendation is restricted exclusively to assigned CRs.']);
    exit;
}

$capacity = (int)($_GET['capacity'] ?? 30);
$date = $_GET['date'] ?? date('Y-m-d');
$day = $_GET['day'] ?? date('l', strtotime($date));
$startTime = $_GET['start_time'] ?? '10:00';
$endTime = $_GET['end_time'] ?? '11:00';

$reqEquipment = [
    'projector' => !empty($_GET['projector']) ? 1 : 0,
    'ac' => !empty($_GET['ac']) ? 1 : 0,
    'computer' => !empty($_GET['computer']) ? 1 : 0,
    'whiteboard' => !empty($_GET['whiteboard']) ? 1 : 0,
];

$results = recommend_classrooms($capacity, $day, $startTime, $endTime, $reqEquipment, $date);
echo json_encode(['success' => true, 'count' => count($results), 'data' => $results]);

<?php
/**
 * Core Business Logic & Helper Functions
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Sanitize string input
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format 24-hour time to 12-hour AM/PM format
 */
function format_time($timeStr) {
    if (!$timeStr) return '';
    return date('g:i A', strtotime($timeStr));
}

/**
 * Check for Schedule Conflicts
 * Overlap condition: new_start < existing_end AND new_end > existing_start
 * Checks: Room, Teacher, and Section on the given Day
 */
function check_schedule_conflict($room_id, $teacher_id, $section_id, $day, $start_time, $end_time, $exclude_id = null) {
    $pdo = getDBConnection();

    // 0. Check if room is under maintenance
    $stmt = $pdo->prepare("SELECT room_number, status FROM classrooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
    if ($room && $room['status'] === 'maintenance') {
        return [
            'has_conflict' => true,
            'type' => 'maintenance',
            'reason' => "Classroom {$room['room_number']} is currently marked under maintenance and cannot be scheduled."
        ];
    }

    // 1. Check Room Collision
    $sqlRoom = "SELECT s.*, c.course_code, c.course_name, u.name as teacher_name, sec.section_name 
                FROM schedules s
                JOIN courses c ON s.course_id = c.id
                JOIN users u ON s.teacher_id = u.id
                JOIN sections sec ON s.section_id = sec.id
                WHERE s.classroom_id = ? 
                  AND s.day = ? 
                  AND (? < s.end_time AND ? > s.start_time)";
    $paramsRoom = [$room_id, $day, $start_time, $end_time];
    if ($exclude_id) {
        $sqlRoom .= " AND s.id != ?";
        $paramsRoom[] = $exclude_id;
    }
    $stmtRoom = $pdo->prepare($sqlRoom);
    $stmtRoom->execute($paramsRoom);
    $roomConflict = $stmtRoom->fetch();

    if ($roomConflict) {
        return [
            'has_conflict' => true,
            'type' => 'room',
            'reason' => "Room {$room['room_number']} is already occupied by {$roomConflict['course_code']} ({$roomConflict['section_name']}) from " . format_time($roomConflict['start_time']) . " to " . format_time($roomConflict['end_time']) . "."
        ];
    }

    // 2. Check Teacher Collision
    $sqlTeacher = "SELECT s.*, c.course_code, r.room_number, sec.section_name 
                   FROM schedules s
                   JOIN courses c ON s.course_id = c.id
                   JOIN classrooms r ON s.classroom_id = r.id
                   JOIN sections sec ON s.section_id = sec.id
                   WHERE s.teacher_id = ? 
                     AND s.day = ? 
                     AND (? < s.end_time AND ? > s.start_time)";
    $paramsTeacher = [$teacher_id, $day, $start_time, $end_time];
    if ($exclude_id) {
        $sqlTeacher .= " AND s.id != ?";
        $paramsTeacher[] = $exclude_id;
    }
    $stmtTeacher = $pdo->prepare($sqlTeacher);
    $stmtTeacher->execute($paramsTeacher);
    $teacherConflict = $stmtTeacher->fetch();

    if ($teacherConflict) {
        return [
            'has_conflict' => true,
            'type' => 'teacher',
            'reason' => "Teacher is already scheduled to teach {$teacherConflict['course_code']} in {$teacherConflict['room_number']} from " . format_time($teacherConflict['start_time']) . " to " . format_time($teacherConflict['end_time']) . "."
        ];
    }

    // 3. Check Section Collision
    $sqlSection = "SELECT s.*, c.course_code, r.room_number, u.name as teacher_name 
                   FROM schedules s
                   JOIN courses c ON s.course_id = c.id
                   JOIN classrooms r ON s.classroom_id = r.id
                   JOIN users u ON s.teacher_id = u.id
                   WHERE s.section_id = ? 
                     AND s.day = ? 
                     AND (? < s.end_time AND ? > s.start_time)";
    $paramsSection = [$section_id, $day, $start_time, $end_time];
    if ($exclude_id) {
        $sqlSection .= " AND s.id != ?";
        $paramsSection[] = $exclude_id;
    }
    $stmtSection = $pdo->prepare($sqlSection);
    $stmtSection->execute($paramsSection);
    $sectionConflict = $stmtSection->fetch();

    if ($sectionConflict) {
        return [
            'has_conflict' => true,
            'type' => 'section',
            'reason' => "This section already has {$sectionConflict['course_code']} in {$sectionConflict['room_number']} from " . format_time($sectionConflict['start_time']) . " to " . format_time($sectionConflict['end_time']) . "."
        ];
    }

    return ['has_conflict' => false, 'type' => null, 'reason' => null];
}

/**
 * Check for Booking Conflicts
 * Checks regular weekly timetable on that day of week, plus any approved bookings on that date
 */
function check_booking_conflict($room_id, $date, $start_time, $end_time, $exclude_booking_id = null) {
    $pdo = getDBConnection();
    $dayOfWeek = date('l', strtotime($date));

    // 0. Check classroom status
    $stmt = $pdo->prepare("SELECT room_number, status FROM classrooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
    if (!$room) {
        return ['has_conflict' => true, 'reason' => 'Invalid classroom specified.'];
    }
    if ($room['status'] === 'maintenance') {
        return ['has_conflict' => true, 'reason' => "Room {$room['room_number']} is currently under maintenance."];
    }

    // 1. Check against weekly class schedule on this day
    $sqlSchedule = "SELECT s.*, c.course_code, c.course_name 
                    FROM schedules s
                    JOIN courses c ON s.course_id = c.id
                    WHERE s.classroom_id = ? 
                      AND s.day = ? 
                      AND (? < s.end_time AND ? > s.start_time)";
    $stmtSchedule = $pdo->prepare($sqlSchedule);
    $stmtSchedule->execute([$room_id, $dayOfWeek, $start_time, $end_time]);
    $schedConflict = $stmtSchedule->fetch();

    if ($schedConflict) {
        return [
            'has_conflict' => true,
            'reason' => "Room {$room['room_number']} has a regular scheduled class ({$schedConflict['course_code']}) from " . format_time($schedConflict['start_time']) . " to " . format_time($schedConflict['end_time']) . " on {$dayOfWeek}s."
        ];
    }

    // 2. Check against other approved bookings on this date
    $sqlBooking = "SELECT b.*, u.name as booked_by 
                   FROM bookings b
                   JOIN users u ON b.user_id = u.id
                   WHERE b.classroom_id = ? 
                     AND b.date = ? 
                     AND b.status = 'approved'
                     AND (? < b.end_time AND ? > b.start_time)";
    $paramsBooking = [$room_id, $date, $start_time, $end_time];
    if ($exclude_booking_id) {
        $sqlBooking .= " AND b.id != ?";
        $paramsBooking[] = $exclude_booking_id;
    }
    $stmtBooking = $pdo->prepare($sqlBooking);
    $stmtBooking->execute($paramsBooking);
    $bookingConflict = $stmtBooking->fetch();

    if ($bookingConflict) {
        return [
            'has_conflict' => true,
            'reason' => "Room {$room['room_number']} is already booked by {$bookingConflict['booked_by']} for '{$bookingConflict['purpose']}' from " . format_time($bookingConflict['start_time']) . " to " . format_time($bookingConflict['end_time']) . "."
        ];
    }

    return ['has_conflict' => false, 'reason' => null];
}

/**
 * Submit Classroom Booking Request (CR-Only Server-Side Enforced)
 * Returns: ['success' => bool, 'error' => ?string]
 */
function submit_cr_classroom_booking(array $user, array $input): array {
    if (!function_exists('is_cr_student') || !is_cr_student($user)) {
        return ['success' => false, 'error' => 'Unauthorized: Only assigned Class Representatives (CRs) can submit classroom booking requests.'];
    }

    $classroomId = (int)($input['classroom_id'] ?? 0);
    $date = trim($input['date'] ?? '');
    $startTime = trim($input['start_time'] ?? '');
    $endTime = trim($input['end_time'] ?? '');
    $purpose = trim($input['purpose'] ?? '');
    $attendance = (int)($input['expected_attendance'] ?? 30);

    if (!$classroomId || empty($date) || empty($startTime) || empty($endTime) || empty($purpose)) {
        return ['success' => false, 'error' => 'Please complete all required booking fields.'];
    }
    if ($startTime >= $endTime) {
        return ['success' => false, 'error' => 'Start time must be strictly before end time.'];
    }
    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        return ['success' => false, 'error' => 'Booking date cannot be in the past.'];
    }
    if ($attendance < 1) {
        return ['success' => false, 'error' => 'Expected attendance must be at least 1.'];
    }

    $conflict = check_booking_conflict($classroomId, $date, $startTime, $endTime);
    if ($conflict['has_conflict']) {
        return ['success' => false, 'error' => 'Booking Conflict: ' . $conflict['reason']];
    }

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            INSERT INTO bookings (
                user_id, classroom_id, date, start_time, end_time, purpose,
                expected_attendance, status, cr_department, cr_batch, cr_semester, cr_section
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user['id'],
            $classroomId,
            $date,
            $startTime,
            $endTime,
            $purpose,
            $attendance,
            $user['cr_department'],
            $user['cr_batch'],
            $user['cr_semester'],
            $user['cr_section']
        ]);

        // Notify Administrators of the new CR booking request
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
        $roomStmt = $pdo->prepare("SELECT room_number FROM classrooms WHERE id = ?");
        $roomStmt->execute([$classroomId]);
        $rNum = $roomStmt->fetchColumn();

        $crContext = "{$user['cr_batch']} ({$user['cr_section']}, {$user['cr_semester']})";
        foreach ($admins as $adm) {
            create_notification(
                $adm['id'],
                "New booking request from CR {$user['name']} [{$crContext}] for {$rNum} on {$date}.",
                'booking',
                'admin/bookings.php'
            );
        }

        return ['success' => true, 'error' => null];
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Database error while submitting booking request.'];
    }
}

/**
 * Real-time Classroom Availability Checker
 * Returns: ['status' => 'available'|'occupied'|'maintenance', 'details' => string]
 */
function get_room_availability($room_id, $day, $start_time, $end_time, $date = null) {
    $pdo = getDBConnection();

    // Check maintenance status
    $stmt = $pdo->prepare("SELECT status, room_number FROM classrooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
    if (!$room) return ['status' => 'unknown', 'details' => 'Not found'];
    if ($room['status'] === 'maintenance') {
        return ['status' => 'maintenance', 'details' => 'Under Maintenance'];
    }

    // Check class schedule
    $stmtSched = $pdo->prepare("SELECT s.*, c.course_code, u.name as teacher_name 
                                FROM schedules s 
                                JOIN courses c ON s.course_id = c.id
                                JOIN users u ON s.teacher_id = u.id
                                WHERE s.classroom_id = ? AND s.day = ? 
                                AND (? < s.end_time AND ? > s.start_time)");
    $stmtSched->execute([$room_id, $day, $start_time, $end_time]);
    $sched = $stmtSched->fetch();
    if ($sched) {
        return [
            'status' => 'occupied',
            'details' => "Class: {$sched['course_code']} (" . format_time($sched['start_time']) . " - " . format_time($sched['end_time']) . ")"
        ];
    }

    // Check approved booking if date is provided
    if ($date) {
        $stmtBook = $pdo->prepare("SELECT b.*, u.name as booked_by 
                                   FROM bookings b 
                                   JOIN users u ON b.user_id = u.id
                                   WHERE b.classroom_id = ? AND b.date = ? AND b.status = 'approved' 
                                   AND (? < b.end_time AND ? > b.start_time)");
        $stmtBook->execute([$room_id, $date, $start_time, $end_time]);
        $booking = $stmtBook->fetch();
        if ($booking) {
            return [
                'status' => 'occupied',
                'details' => "Booked by {$booking['booked_by']} (" . format_time($booking['start_time']) . " - " . format_time($booking['end_time']) . ")"
            ];
        }
    }

    return ['status' => 'available', 'details' => 'Available'];
}

/**
 * Automatic Classroom Recommendation Engine
 * Matches required capacity, time slot, and equipment.
 * Ranks by closest capacity: smallest suitable room first to minimize wasted seats.
 */
function recommend_classrooms($capacity, $day, $start_time, $end_time, $required_equipment = [], $date = null) {
    $pdo = getDBConnection();

    // Base query for active classrooms with capacity >= required
    $sql = "SELECT * FROM classrooms WHERE status = 'active' AND capacity >= ?";
    $params = [$capacity];

    // Equipment filters
    if (!empty($required_equipment['projector'])) {
        $sql .= " AND projector = 1";
    }
    if (!empty($required_equipment['ac'])) {
        $sql .= " AND ac = 1";
    }
    if (!empty($required_equipment['computer'])) {
        $sql .= " AND computer = 1";
    }
    if (!empty($required_equipment['whiteboard'])) {
        $sql .= " AND whiteboard = 1";
    }

    // Rank by closest capacity to avoid unnecessary occupation of oversized rooms
    $sql .= " ORDER BY (capacity - ?) ASC, capacity ASC";
    $params[] = $capacity;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $candidates = $stmt->fetchAll();

    $recommendations = [];
    $rank = 1;

    foreach ($candidates as $room) {
        // Check availability for this candidate
        $avail = get_room_availability($room['id'], $day, $start_time, $end_time, $date);
        if ($avail['status'] === 'available') {
            $room['rank'] = $rank++;
            $room['capacity_diff'] = $room['capacity'] - $capacity;
            $recommendations[] = $room;
        }
    }

    return $recommendations;
}

/**
 * Notification Helper Functions
 */
function create_notification($user_id, $message, $type = 'general', $link = null) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link, is_read) VALUES (?, ?, ?, ?, 0)");
    return $stmt->execute([$user_id, $message, $type, $link]);
}

function get_unread_notifications_count($user_id) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int) $stmt->fetchColumn();
}

function get_user_notifications($user_id, $limit = 8) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * UI Badges Helper Functions
 */
function get_status_badge($status) {
    switch (strtolower($status)) {
        case 'active':
        case 'available':
        case 'approved':
        case 'resolved':
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i>' . htmlspecialchars($status) . '</span>';
        case 'pending':
        case 'assigned':
            return '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"><i class="fa-solid fa-clock me-1"></i>' . htmlspecialchars($status) . '</span>';
        case 'in progress':
            return '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1"><i class="fa-solid fa-screwdriver-wrench me-1"></i>' . htmlspecialchars($status) . '</span>';
        case 'reported':
            return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="fa-solid fa-flag me-1"></i>' . htmlspecialchars($status) . '</span>';
        case 'maintenance':
        case 'occupied':
        case 'rejected':
            return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fa-solid fa-circle-xmark me-1"></i>' . htmlspecialchars($status) . '</span>';
        default:
            return '<span class="badge bg-secondary-subtle text-secondary border px-2 py-1">' . htmlspecialchars($status) . '</span>';
    }
}

function get_priority_badge($priority) {
    switch (strtolower($priority)) {
        case 'urgent':
            return '<span class="badge bg-danger text-white"><i class="fa-solid fa-fire me-1"></i>Urgent</span>';
        case 'high':
            return '<span class="badge bg-danger-subtle text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>High</span>';
        case 'medium':
            return '<span class="badge bg-warning-subtle text-warning-emphasis"><i class="fa-solid fa-circle-exclamation me-1"></i>Medium</span>';
        case 'low':
        default:
            return '<span class="badge bg-info-subtle text-info-emphasis"><i class="fa-solid fa-circle-info me-1"></i>Low</span>';
    }
}

<?php
/**
 * Room Booking Request & History (Teacher)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('teacher');
$user = current_user();
$pdo = getDBConnection();

$error = '';
$success = '';

// Pre-fill parameters if arriving from the Recommendation Engine
$preRoomId = (int)($_GET['room_id'] ?? 0);
$preDate = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$preStart = $_GET['start_time'] ?? '14:00';
$preEnd = $_GET['end_time'] ?? '15:00';
$preAttendance = (int)($_GET['attendance'] ?? 45);

// Handle Booking Request Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    $classroomId = (int)($_POST['classroom_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';
    $purpose = trim($_POST['purpose'] ?? '');
    $attendance = (int)($_POST['expected_attendance'] ?? 30);

    if (!$classroomId || empty($date) || empty($startTime) || empty($endTime) || empty($purpose)) {
        $error = 'Please complete all required fields.';
    } elseif ($startTime >= $endTime) {
        $error = 'Start time must be strictly before end time.';
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error = 'Booking date cannot be in the past.';
    } else {
        // Run Conflict Detection (Checks weekly schedule and existing approved bookings)
        $conflict = check_booking_conflict($classroomId, $date, $startTime, $endTime);

        if ($conflict['has_conflict']) {
            $error = '<strong>Booking Conflict:</strong> ' . $conflict['reason'];
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO bookings (user_id, classroom_id, date, start_time, end_time, purpose, expected_attendance, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $stmt->execute([$user['id'], $classroomId, $date, $startTime, $endTime, $purpose, $attendance]);

                // Notify Administrators of new booking request
                $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
                $roomStmt = $pdo->prepare("SELECT room_number FROM classrooms WHERE id = ?");
                $roomStmt->execute([$classroomId]);
                $rNum = $roomStmt->fetchColumn();

                foreach ($admins as $adm) {
                    create_notification(
                        $adm['id'], 
                        "New booking request submitted by {$user['name']} for {$rNum} on {$date}.", 
                        'booking', 
                        'admin/bookings.php'
                    );
                }

                $_SESSION['flash_success'] = 'Booking request submitted successfully! Your request is currently "Pending" administrative approval.';
                header('Location: ' . BASE_URL . 'teacher/booking.php');
                exit;
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all classrooms for selector
$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY building ASC, room_number ASC")->fetchAll();

// Fetch teacher's booking history
$stmtHistory = $pdo->prepare("
    SELECT b.*, r.room_number, r.building, r.capacity 
    FROM bookings b
    JOIN classrooms r ON b.classroom_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.date DESC, b.start_time DESC
");
$stmtHistory->execute([$user['id']]);
$bookingHistory = $stmtHistory->fetchAll();

$pageTitle = 'Request Room Booking';
$pageSubtitle = 'Reserve a lecture hall or laboratory for makeup classes, seminars, or department events';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Booking Form -->
    <div class="col-lg-5">
        <div class="card card-modern border-0 p-4">
            <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-calendar-plus text-primary me-2"></i>New Reservation Request</h5>
            <p class="text-muted small mb-4">Requests are instantly checked for timetable collisions.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="submit_booking" value="1">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Target Classroom <span class="text-danger">*</span></label>
                    <select name="classroom_id" class="form-select" required>
                        <option value="">-- Choose Classroom --</option>
                        <?php foreach ($classrooms as $cr): ?>
                            <option value="<?= $cr['id'] ?>" <?= ($preRoomId === (int)$cr['id']) ? 'selected' : '' ?> <?= $cr['status'] === 'maintenance' ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($cr['room_number']) ?> (Cap: <?= $cr['capacity'] ?>, <?= htmlspecialchars($cr['building']) ?>) <?= $cr['status'] === 'maintenance' ? '[Under Maintenance]' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Reservation Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($preDate) ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Start Time <span class="text-danger">*</span></label>
                        <input type="time" name="start_time" class="form-control" value="<?= htmlspecialchars($preStart) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">End Time <span class="text-danger">*</span></label>
                        <input type="time" name="end_time" class="form-control" value="<?= htmlspecialchars($preEnd) ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Expected Attendees <span class="text-danger">*</span></label>
                    <input type="number" name="expected_attendance" class="form-control" min="1" value="<?= htmlspecialchars($preAttendance) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Purpose &amp; Event Details <span class="text-danger">*</span></label>
                    <textarea name="purpose" class="form-control" rows="3" placeholder="e.g. Makeup class for CSM 2224 Internet Programming due to university sports gala" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="fa-solid fa-paper-plane me-2"></i>Check Conflict &amp; Submit Request
                </button>
            </form>
        </div>
    </div>

    <!-- Booking Requests History -->
    <div class="col-lg-7">
        <div class="card card-modern border-0">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i>My Booking Records
                </h5>
                <span class="text-muted small">Total: <?= count($bookingHistory) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($bookingHistory)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-regular fa-calendar-xmark fs-2 opacity-50 mb-2"></i>
                        <p class="small mb-0">No booking requests made yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Classroom</th>
                                    <th>Date &amp; Time</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookingHistory as $b): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <?= htmlspecialchars($b['room_number']) ?>
                                            </span>
                                            <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($b['building']) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold small"><?= date('M d, Y', strtotime($b['date'])) ?></div>
                                            <span class="text-muted" style="font-size: 0.75rem;"><?= format_time($b['start_time']) ?> - <?= format_time($b['end_time']) ?></span>
                                        </td>
                                        <td>
                                            <div class="small fw-medium text-dark text-truncate" style="max-width: 170px;" title="<?= htmlspecialchars($b['purpose']) ?>">
                                                <?= htmlspecialchars($b['purpose']) ?>
                                            </div>
                                            <span class="text-muted" style="font-size:0.72rem;"><?= $b['expected_attendance'] ?> Attendees</span>
                                            <?php if ($b['admin_remarks']): ?>
                                                <div class="small text-info-emphasis mt-1 bg-light p-1 rounded" style="font-size:0.72rem;">
                                                    <em>Admin: <?= htmlspecialchars($b['admin_remarks']) ?></em>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= get_status_badge($b['status']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Student Dashboard (with Conditional Server-Side CR Privileges)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = getDBConnection();
$isCR = is_cr_student($user);

$bookingError = '';

// Server-side CR-only Classroom Booking Submission Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_cr_booking'])) {
    if (!$isCR) {
        http_response_code(403);
        $_SESSION['flash_error'] = 'Access denied: Only assigned Class Representatives (CRs) can submit classroom booking requests.';
        header('Location: ' . BASE_URL . 'student/index.php');
        exit;
    }

    $result = submit_cr_classroom_booking($user, $_POST);
    if ($result['success']) {
        $_SESSION['flash_success'] = 'Classroom booking request submitted successfully! Status is now Pending Admin approval.';
        header('Location: ' . BASE_URL . 'student/index.php#my-booking-requests');
        exit;
    } else {
        $bookingError = $result['error'];
    }
}

$todayDay = date('l');

// Determine student's section (preferring CR's assigned section if CR)
$defaultSection = null;
if ($isCR && !empty($user['cr_section'])) {
    $stmtCrSec = $pdo->prepare("SELECT id, section_name, batch FROM sections WHERE section_name = ? ORDER BY id ASC LIMIT 1");
    $stmtCrSec->execute([$user['cr_section']]);
    $defaultSection = $stmtCrSec->fetch();
}
if (!$defaultSection) {
    $defaultSection = $pdo->query("SELECT id, section_name, batch FROM sections ORDER BY id ASC LIMIT 1")->fetch();
}
$sectionId = $defaultSection['id'] ?? 1;

// Fetch today's classes for student's section
$stmtClasses = $pdo->prepare("
    SELECT s.*, c.course_code, c.course_name, r.room_number, r.building, u.name as teacher_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN classrooms r ON s.classroom_id = r.id
    JOIN users u ON s.teacher_id = u.id
    WHERE s.section_id = ? AND s.day = ?
    ORDER BY s.start_time ASC
");
$stmtClasses->execute([$sectionId, $todayDay]);
$todayClasses = $stmtClasses->fetchAll();

// Student active complaints count
$stmtProbs = $pdo->prepare("SELECT COUNT(*) FROM problems WHERE reported_by = ?");
$stmtProbs->execute([$user['id']]);
$totalReported = (int)$stmtProbs->fetchColumn();

// CR-only data queries
$freeRoomsNow = [];
$allClassrooms = [];
$pendingBookings = [];
$bookingHistory = [];

// Booking form defaults / pre-fill (from Available Classrooms or failed POST)
$preRoomId = (int)($_POST['classroom_id'] ?? $_GET['room_id'] ?? 0);
$preDate = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$preStart = $_POST['start_time'] ?? $_GET['start_time'] ?? '14:00';
$preEnd = $_POST['end_time'] ?? $_GET['end_time'] ?? '15:00';
$preAttendance = (int)($_POST['expected_attendance'] ?? $_GET['attendance'] ?? 35);
$prePurpose = $_POST['purpose'] ?? '';

if ($isCR) {
    $currentTime = date('H:i:s');
    $oneHourLater = date('H:i:s', strtotime('+1 hour'));
    $allClassrooms = $pdo->query("SELECT * FROM classrooms ORDER BY building ASC, room_number ASC")->fetchAll();
    foreach ($allClassrooms as $r) {
        if ($r['status'] === 'active') {
            $avail = get_room_availability($r['id'], $todayDay, $currentTime, $oneHourLater, date('Y-m-d'));
            if ($avail['status'] === 'available') {
                $freeRoomsNow[] = $r;
            }
        }
    }

    // Fetch all CR booking records
    $stmtBookings = $pdo->prepare("
        SELECT b.*, r.room_number, r.building, r.capacity
        FROM bookings b
        JOIN classrooms r ON b.classroom_id = r.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC, b.date DESC, b.start_time DESC
    ");
    $stmtBookings->execute([$user['id']]);
    $bookingHistory = $stmtBookings->fetchAll();

    foreach ($bookingHistory as $bk) {
        if ($bk['status'] === 'pending') {
            $pendingBookings[] = $bk;
        }
    }
}

$pageTitle = 'Student Portal';
$pageSubtitle = 'Welcome, ' . htmlspecialchars($user['name']) . ' &bull; ' . htmlspecialchars($user['department']);
if ($isCR) {
    $pageSubtitle .= ' &bull; CR (' . htmlspecialchars($user['cr_batch']) . ', ' . htmlspecialchars($user['cr_section']) . ')';
}
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($isCR): ?>
    <!-- CR Privileges Active Banner -->
    <div class="card card-modern border-0 p-3 mb-4" style="border-left: 4px solid #2563eb !important;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-icon-primary" style="width: 44px; height: 44px; font-size: 1.1rem;">
                    <i class="fa-solid fa-id-badge"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-dark">Class Representative (CR) Privileges Active</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Authorized</span>
                    </div>
                    <div class="small text-muted">
                        <strong>Dept:</strong> <?= htmlspecialchars($user['cr_department']) ?> &bull;
                        <strong>Batch:</strong> <?= htmlspecialchars($user['cr_batch']) ?> &bull;
                        <strong>Semester:</strong> <?= htmlspecialchars($user['cr_semester']) ?> &bull;
                        <strong>Section:</strong> <?= htmlspecialchars($user['cr_section']) ?>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="#book-classroom" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-calendar-plus me-1"></i>Book a Classroom
                </a>
                <a href="<?= BASE_URL ?>student/recommend.php" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Room Recommender
                </a>
                <a href="<?= BASE_URL ?>student/availability.php" class="btn btn-sm btn-outline-success">
                    <i class="fa-solid fa-door-open me-1"></i>Available Classrooms
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Quick Stats -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 <?= $isCR ? 'col-lg-3' : 'col-lg-6' ?>">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-primary"><?= count($todayClasses) ?></div>
                <div class="stat-label">Classes Scheduled Today</div>
                <div class="small text-muted mt-1"><?= $todayDay ?> &bull; <?= htmlspecialchars($defaultSection['section_name'] ?? 'Section A') ?></div>
            </div>
            <div class="stat-icon bg-icon-primary">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
        </div>
    </div>

    <?php if ($isCR): ?>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-modern stat-card">
                <div>
                    <div class="stat-val text-success"><?= count($freeRoomsNow) ?></div>
                    <div class="stat-label">Available Classrooms</div>
                    <div class="small text-muted mt-1"><a href="<?= BASE_URL ?>student/availability.php" class="text-decoration-none">Browse rooms &rarr;</a></div>
                </div>
                <div class="stat-icon bg-icon-success">
                    <i class="fa-solid fa-door-open"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-modern stat-card">
                <div>
                    <div class="stat-val text-info"><?= count($pendingBookings) ?></div>
                    <div class="stat-label">My Booking Requests</div>
                    <div class="small text-muted mt-1"><a href="#my-booking-requests" class="text-decoration-none">View pending &rarr;</a></div>
                </div>
                <div class="stat-icon bg-icon-info">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-sm-6 <?= $isCR ? 'col-lg-3' : 'col-lg-6' ?>">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-warning-emphasis"><?= $totalReported ?></div>
                <div class="stat-label">My Reported Issues</div>
                <div class="small text-muted mt-1"><a href="<?= BASE_URL ?>student/complaints.php" class="text-decoration-none">Track status &rarr;</a></div>
            </div>
            <div class="stat-icon bg-icon-warning">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
        </div>
    </div>
</div>

<!-- Core Student Row: Today's Routine + Secondary Panel -->
<div class="row g-4 mb-4">
    <!-- Today's Routine -->
    <div class="<?= $isCR ? 'col-lg-7' : 'col-lg-8' ?>">
        <div class="card card-modern border-0 h-100">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-calendar-day text-primary me-2"></i>Today's Class Routine (<?= $todayDay ?>)
                </h5>
                <a href="<?= BASE_URL ?>student/schedule.php" class="btn btn-sm btn-outline-primary">Full Routine</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($todayClasses)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-regular fa-face-smile fs-1 text-success opacity-50 mb-2"></i>
                        <h6>No classes scheduled for today!</h6>
                        <p class="small mb-0">Check the weekly routine to review upcoming classes.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Time</th>
                                    <th>Course</th>
                                    <th>Classroom</th>
                                    <th>Instructor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($todayClasses as $c): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold small text-primary"><?= format_time($c['start_time']) ?> - <?= format_time($c['end_time']) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= htmlspecialchars($c['course_name']) ?></div>
                                            <span class="badge bg-dark" style="font-size:0.7rem;"><?= htmlspecialchars($c['course_code']) ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold small"><?= htmlspecialchars($c['room_number']) ?></div>
                                            <span class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($c['building']) ?></span>
                                        </td>
                                        <td>
                                            <span class="small text-secondary"><?= htmlspecialchars($c['teacher_name']) ?></span>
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

    <?php if ($isCR): ?>
        <!-- CR Section 1: Available Classrooms -->
        <div class="col-lg-5" id="available-classrooms">
            <div class="card card-modern border-0 h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-door-open text-success me-2"></i>Available Classrooms
                    </h5>
                    <a href="<?= BASE_URL ?>student/availability.php" class="btn btn-sm btn-outline-success">Search All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($freeRoomsNow)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="fa-solid fa-building-circle-exclamation fs-2 text-secondary opacity-50 mb-2"></i>
                            <p class="small mb-0">All classrooms are currently occupied with scheduled sessions.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($freeRoomsNow, 0, 5) as $fr): ?>
                                <div class="list-group-item p-3 d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold text-dark small"><?= htmlspecialchars($fr['room_number']) ?></div>
                                        <span class="text-muted" style="font-size:0.75rem;">
                                            <?= htmlspecialchars($fr['building']) ?> &bull; <?= $fr['capacity'] ?> Seats
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                                            Free Now
                                        </span>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectRoomForBooking(<?= (int)$fr['id'] ?>)">
                                            Book
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- General Student Quick Helpdesk Links (No Availability Option) -->
        <div class="col-lg-4">
            <div class="card card-modern border-0 h-100">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-bolt text-primary me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body d-flex flex-column gap-3">
                    <a href="<?= BASE_URL ?>student/schedule.php" class="btn btn-outline-primary text-start py-2 px-3">
                        <i class="fa-solid fa-calendar-days me-2"></i>View Weekly Class Routine
                    </a>
                    <a href="<?= BASE_URL ?>student/report_problem.php" class="btn btn-outline-warning text-dark text-start py-2 px-3">
                        <i class="fa-solid fa-bullhorn me-2"></i>Report Classroom Issue
                    </a>
                    <a href="<?= BASE_URL ?>student/complaints.php" class="btn btn-outline-secondary text-start py-2 px-3">
                        <i class="fa-solid fa-bars-progress me-2"></i>Track Complaint Status
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($isCR): ?>
    <!-- CR Sections 2 & 3: Book a Classroom + My Booking Requests -->
    <div class="row g-4 mb-4">
        <!-- Book a Classroom -->
        <div class="col-lg-5" id="book-classroom">
            <div class="card card-modern border-0 p-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-calendar-plus text-primary me-2"></i>Book a Classroom
                    </h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">CR Only</span>
                </div>
                <p class="text-muted small mb-3">
                    Requesting for <strong><?= htmlspecialchars($user['cr_batch']) ?></strong> &bull;
                    <strong><?= htmlspecialchars($user['cr_semester']) ?></strong> &bull;
                    <strong><?= htmlspecialchars($user['cr_section']) ?></strong>
                </p>

                <?php if ($bookingError): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-3 small">
                        <i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i>
                        <div><?= htmlspecialchars($bookingError) ?></div>
                    </div>
                <?php endif; ?>

                <div id="crConflictNotice" class="alert d-none small mb-3"></div>

                <form method="POST" id="crBookingForm">
                    <input type="hidden" name="submit_cr_booking" value="1">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Classroom <span class="text-danger">*</span></label>
                        <select name="classroom_id" id="crClassroomSelect" class="form-select" required onchange="checkCRBookingConflict()">
                            <option value="">-- Choose Classroom --</option>
                            <?php foreach ($allClassrooms as $cr): ?>
                                <option value="<?= $cr['id'] ?>" <?= ($preRoomId === (int)$cr['id']) ? 'selected' : '' ?> <?= $cr['status'] === 'maintenance' ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($cr['room_number']) ?> (Cap: <?= $cr['capacity'] ?>, <?= htmlspecialchars($cr['building']) ?>) <?= $cr['status'] === 'maintenance' ? '[Under Maintenance]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Date <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="crBookingDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($preDate) ?>" required onchange="checkCRBookingConflict()">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Start Time <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" id="crStartTime" class="form-control" value="<?= htmlspecialchars($preStart) ?>" required onchange="checkCRBookingConflict()">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">End Time <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" id="crEndTime" class="form-control" value="<?= htmlspecialchars($preEnd) ?>" required onchange="checkCRBookingConflict()">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Expected Attendance <span class="text-danger">*</span></label>
                        <input type="number" name="expected_attendance" class="form-control" min="1" value="<?= (int)$preAttendance ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Purpose / Class Details <span class="text-danger">*</span></label>
                        <textarea name="purpose" class="form-control" rows="2" placeholder="e.g. Extra tutorial or makeup class for <?= htmlspecialchars($user['cr_batch']) ?>" required><?= htmlspecialchars($prePurpose) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <i class="fa-solid fa-paper-plane me-2"></i>Submit Booking Request
                    </button>
                </form>
            </div>
        </div>

        <!-- My Booking Requests (Active Pending Requests) -->
        <div class="col-lg-7" id="my-booking-requests">
            <div class="card card-modern border-0 h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-hourglass-half text-warning me-2"></i>My Booking Requests
                    </h5>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        <?= count($pendingBookings) ?> Pending
                    </span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($pendingBookings)): ?>
                        <div class="p-5 text-center text-muted">
                            <i class="fa-regular fa-calendar-check fs-2 text-success opacity-50 mb-2"></i>
                            <h6 class="mb-1">No pending booking requests</h6>
                            <p class="small mb-0">Submit a new request using the Book a Classroom form on the left.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Classroom</th>
                                        <th>Date &amp; Time</th>
                                        <th>Purpose &amp; Group</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingBookings as $pb): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                    <?= htmlspecialchars($pb['room_number']) ?>
                                                </span>
                                                <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($pb['building']) ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-bold small"><?= date('M d, Y', strtotime($pb['date'])) ?></div>
                                                <span class="text-muted" style="font-size:0.75rem;"><?= format_time($pb['start_time']) ?> - <?= format_time($pb['end_time']) ?></span>
                                            </td>
                                            <td>
                                                <div class="small fw-semibold text-dark"><?= htmlspecialchars($pb['purpose']) ?></div>
                                                <span class="text-muted" style="font-size:0.72rem;">
                                                    <?= htmlspecialchars($pb['cr_batch'] ?: $user['cr_batch']) ?> &bull;
                                                    <?= htmlspecialchars($pb['cr_section'] ?: $user['cr_section']) ?>
                                                    (<?= (int)$pb['expected_attendance'] ?> seats)
                                                </span>
                                            </td>
                                            <td><?= get_status_badge($pb['status']) ?></td>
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

    <!-- CR Section 4: Booking History -->
    <div class="card card-modern border-0 mb-4" id="booking-history">
        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i>Booking History
            </h5>
            <span class="text-muted small">Total Records: <?= count($bookingHistory) ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($bookingHistory)): ?>
                <div class="p-4 text-center text-muted">
                    <i class="fa-regular fa-calendar-xmark fs-2 opacity-50 mb-2"></i>
                    <p class="small mb-0">No booking history found yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>ID</th>
                                <th>Classroom</th>
                                <th>Date &amp; Time</th>
                                <th>Assigned Group</th>
                                <th>Purpose &amp; Admin Remarks</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookingHistory as $bh): ?>
                                <tr>
                                    <td><span class="fw-bold small text-dark">#BK-<?= $bh['id'] ?></span></td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <?= htmlspecialchars($bh['room_number']) ?>
                                        </span>
                                        <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($bh['building']) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold small"><?= date('M d, Y', strtotime($bh['date'])) ?></div>
                                        <span class="text-muted" style="font-size:0.75rem;"><?= format_time($bh['start_time']) ?> - <?= format_time($bh['end_time']) ?></span>
                                    </td>
                                    <td>
                                        <div class="small fw-medium text-dark"><?= htmlspecialchars($bh['cr_batch'] ?: $user['cr_batch']) ?></div>
                                        <span class="text-muted" style="font-size:0.72rem;">
                                            <?= htmlspecialchars($bh['cr_semester'] ?: $user['cr_semester']) ?> &bull;
                                            <?= htmlspecialchars($bh['cr_section'] ?: $user['cr_section']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small text-dark"><?= htmlspecialchars($bh['purpose']) ?></div>
                                        <?php if (!empty($bh['admin_remarks'])): ?>
                                            <div class="small text-info-emphasis mt-1 bg-light p-1 rounded" style="font-size:0.74rem;">
                                                <em>Admin: <?= htmlspecialchars($bh['admin_remarks']) ?></em>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= get_status_badge($bh['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function selectRoomForBooking(roomId) {
        const select = document.getElementById('crClassroomSelect');
        if (select) {
            select.value = String(roomId);
            checkCRBookingConflict();
            document.getElementById('book-classroom').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    async function checkCRBookingConflict() {
        const roomId = document.getElementById('crClassroomSelect')?.value;
        const date = document.getElementById('crBookingDate')?.value;
        const start = document.getElementById('crStartTime')?.value;
        const end = document.getElementById('crEndTime')?.value;
        const box = document.getElementById('crConflictNotice');

        if (!box || !roomId || !date || !start || !end) {
            if (box) box.classList.add('d-none');
            return;
        }
        if (start >= end) {
            box.className = 'alert alert-warning small mb-3';
            box.innerHTML = '<i class="fa-solid fa-clock me-1"></i>End time must be after start time.';
            return;
        }

        try {
            const url = `${window.BASE_URL}api/check_conflict.php?type=booking&room_id=${encodeURIComponent(roomId)}&date=${encodeURIComponent(date)}&start_time=${encodeURIComponent(start)}&end_time=${encodeURIComponent(end)}`;
            const res = await fetch(url);
            const data = await res.json();
            if (data.has_conflict) {
                box.className = 'alert alert-danger small mb-3';
                box.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-1"></i><strong>Conflict:</strong> ${data.reason}`;
            } else {
                box.className = 'alert alert-success small mb-3';
                box.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>Classroom is free for this slot.';
            }
        } catch (err) {
            box.classList.add('d-none');
        }
    }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

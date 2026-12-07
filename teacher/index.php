<?php
/**
 * Teacher / Faculty Dashboard
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('teacher');
$user = current_user();
$pdo = getDBConnection();

$todayDay = date('l');

// Fetch today's classes for this teacher
$stmtToday = $pdo->prepare("
    SELECT s.*, c.course_code, c.course_name, r.room_number, r.building, sec.section_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN classrooms r ON s.classroom_id = r.id
    JOIN sections sec ON s.section_id = sec.id
    WHERE s.teacher_id = ? AND s.day = ?
    ORDER BY s.start_time ASC
");
$stmtToday->execute([$user['id'], $todayDay]);
$myTodayClasses = $stmtToday->fetchAll();

// Teacher bookings count
$stmtBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'pending'");
$stmtBookings->execute([$user['id']]);
$myPendingBookings = $stmtBookings->fetchColumn();

// Teacher recent bookings
$stmtMyBookings = $pdo->prepare("
    SELECT b.*, r.room_number, r.building 
    FROM bookings b
    JOIN classrooms r ON b.classroom_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.date DESC, b.start_time DESC
    LIMIT 5
");
$stmtMyBookings->execute([$user['id']]);
$myBookingsList = $stmtMyBookings->fetchAll();

// Teacher complaints count
$stmtProbs = $pdo->prepare("SELECT COUNT(*) FROM problems WHERE reported_by = ? AND status != 'Resolved'");
$stmtProbs->execute([$user['id']]);
$myOpenIssues = $stmtProbs->fetchColumn();

$pageTitle = 'Faculty Teacher Portal';
$pageSubtitle = 'Welcome back, ' . htmlspecialchars($user['name']) . ' &bull; ' . htmlspecialchars($user['department']);
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Quick Stats -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-primary"><?= count($myTodayClasses) ?></div>
                <div class="stat-label">Classes Scheduled Today</div>
                <div class="small text-muted mt-1"><?= $todayDay ?></div>
            </div>
            <div class="stat-icon bg-icon-primary">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-warning-emphasis"><?= $myPendingBookings ?></div>
                <div class="stat-label">Pending Room Requests</div>
                <div class="small text-muted mt-1"><a href="<?= BASE_URL ?>teacher/booking.php" class="text-decoration-none">Manage requests &rarr;</a></div>
            </div>
            <div class="stat-icon bg-icon-warning">
                <i class="fa-solid fa-calendar-plus"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-danger"><?= $myOpenIssues ?></div>
                <div class="stat-label">Reported Issues In Progress</div>
                <div class="small text-muted mt-1"><a href="<?= BASE_URL ?>teacher/my_problems.php" class="text-decoration-none">Track status &rarr;</a></div>
            </div>
            <div class="stat-icon bg-icon-danger">
                <i class="fa-solid fa-wrench"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Action Banner -->
<div class="card card-modern p-4 mb-4 bg-white border-0">
    <div class="row align-items-center g-3">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i>Need an Extra Room or Makeup Class?</h5>
            <p class="text-muted small mb-0">Use our Smart Room Recommendation engine to find available classrooms matching your exact student count and equipment needs (Projector, AC) with zero seat wastage.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="<?= BASE_URL ?>teacher/recommend.php" class="btn btn-primary py-2 px-3">
                <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Open Room Recommender
            </a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Today's Teaching Schedule -->
    <div class="col-lg-7">
        <div class="card card-modern border-0">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-calendar-day text-primary me-2"></i>Today's Classes (<?= $todayDay ?>)
                </h5>
                <a href="<?= BASE_URL ?>teacher/schedule.php" class="btn btn-sm btn-outline-primary">Full Routine</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($myTodayClasses)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-regular fa-calendar-check fs-2 text-success opacity-50 mb-2"></i>
                        <p class="small mb-0">You have no scheduled classes for today!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Time</th>
                                    <th>Course</th>
                                    <th>Classroom</th>
                                    <th>Section</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myTodayClasses as $c): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold small text-primary"><?= format_time($c['start_time']) ?> - <?= format_time($c['end_time']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-dark"><?= htmlspecialchars($c['course_name']) ?></div>
                                            <span class="badge bg-dark" style="font-size:0.7rem;"><?= htmlspecialchars($c['course_code']) ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold small"><?= htmlspecialchars($c['room_number']) ?></div>
                                            <span class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($c['building']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary border"><?= htmlspecialchars($c['section_name']) ?></span>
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

    <!-- My Room Bookings -->
    <div class="col-lg-5">
        <div class="card card-modern border-0">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>My Booking Requests
                </h5>
                <a href="<?= BASE_URL ?>teacher/booking.php" class="btn btn-sm btn-outline-warning text-dark">Request Room</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($myBookingsList)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-regular fa-calendar-plus fs-2 text-secondary opacity-50 mb-2"></i>
                        <p class="small mb-0">No booking requests submitted yet.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($myBookingsList as $b): ?>
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small text-dark"><?= htmlspecialchars($b['room_number']) ?> &bull; <?= date('M d, Y', strtotime($b['date'])) ?></span>
                                    <?= get_status_badge($b['status']) ?>
                                </div>
                                <div class="text-muted small mb-1">
                                    <i class="fa-regular fa-clock me-1"></i><?= format_time($b['start_time']) ?> - <?= format_time($b['end_time']) ?>
                                </div>
                                <div class="small text-truncate text-secondary">
                                    <strong>Purpose:</strong> <?= htmlspecialchars($b['purpose']) ?>
                                </div>
                                <?php if ($b['admin_remarks']): ?>
                                    <div class="mt-1 small bg-light p-1 rounded text-primary">
                                        <em>Admin: <?= htmlspecialchars($b['admin_remarks']) ?></em>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

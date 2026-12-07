<?php
/**
 * Student Dashboard
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = getDBConnection();

$todayDay = date('l');

// Find student's section (defaulting to Section A for demo student)
$stmtSec = $pdo->query("SELECT id, section_name, batch FROM sections ORDER BY id ASC LIMIT 1");
$defaultSection = $stmtSec->fetch();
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
$totalReported = $stmtProbs->fetchColumn();

// Fetch Free Classrooms Right Now
$currentTime = date('H:i:s');
$oneHourLater = date('H:i:s', strtotime('+1 hour'));
$allRooms = $pdo->query("SELECT * FROM classrooms WHERE status = 'active' ORDER BY room_number ASC")->fetchAll();
$freeRoomsNow = [];
foreach ($allRooms as $r) {
    $avail = get_room_availability($r['id'], $todayDay, $currentTime, $oneHourLater, date('Y-m-d'));
    if ($avail['status'] === 'available') {
        $freeRoomsNow[] = $r;
    }
}

$pageTitle = 'Student Portal';
$pageSubtitle = 'Welcome, ' . htmlspecialchars($user['name']) . ' &bull; ' . htmlspecialchars($user['department']);
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Quick Stats -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-4">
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
    <div class="col-sm-6 col-lg-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-success"><?= count($freeRoomsNow) ?></div>
                <div class="stat-label">Free Rooms Right Now</div>
                <div class="small text-muted mt-1"><a href="<?= BASE_URL ?>student/availability.php" class="text-decoration-none">Find study room &rarr;</a></div>
            </div>
            <div class="stat-icon bg-icon-success">
                <i class="fa-solid fa-door-open"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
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

<div class="row g-4 mb-4">
    <!-- Today's Routine -->
    <div class="col-lg-7">
        <div class="card card-modern border-0">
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
                        <p class="small mb-0">Enjoy your free time or reserve a room for group study.</p>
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

    <!-- Free Classrooms Right Now -->
    <div class="col-lg-5">
        <div class="card card-modern border-0">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-door-open text-success me-2"></i>Available Study Rooms
                </h5>
                <a href="<?= BASE_URL ?>student/availability.php" class="btn btn-sm btn-outline-success">Check All</a>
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
                            <div class="list-group-item p-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold text-dark small"><?= htmlspecialchars($fr['room_number']) ?></div>
                                    <span class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($fr['building']) ?> &bull; <?= htmlspecialchars($fr['floor']) ?></span>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                                        <i class="fa-solid fa-circle-check me-1"></i>Free Now
                                    </span>
                                    <div class="text-muted" style="font-size:0.72rem;"><?= $fr['capacity'] ?> Seats</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

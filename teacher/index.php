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

// Teacher total weekly scheduled slots
$stmtWeekly = $pdo->prepare("SELECT COUNT(*) FROM schedules WHERE teacher_id = ?");
$stmtWeekly->execute([$user['id']]);
$myWeeklyClasses = (int)$stmtWeekly->fetchColumn();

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
                <div class="stat-val text-info"><?= $myWeeklyClasses ?></div>
                <div class="stat-label">Weekly Scheduled Classes</div>
                <div class="small text-muted mt-1"><a href="<?= BASE_URL ?>teacher/schedule.php" class="text-decoration-none">View full timetable &rarr;</a></div>
            </div>
            <div class="stat-icon bg-icon-info">
                <i class="fa-solid fa-calendar-week"></i>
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

    <!-- Quick Faculty Actions -->
    <div class="col-lg-5">
        <div class="card card-modern border-0 h-100">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-bolt text-primary me-2"></i>Faculty Tools &amp; Support
                </h5>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <a href="<?= BASE_URL ?>teacher/schedule.php" class="btn btn-outline-primary text-start py-2 px-3">
                    <i class="fa-solid fa-calendar-week me-2"></i>View Personal Teaching Timetable
                </a>
                <a href="<?= BASE_URL ?>teacher/recommend.php" class="btn btn-outline-info text-dark text-start py-2 px-3">
                    <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Smart Classroom Recommender
                </a>
                <a href="<?= BASE_URL ?>teacher/availability.php" class="btn btn-outline-success text-start py-2 px-3">
                    <i class="fa-solid fa-magnifying-glass-chart me-2"></i>Check Live Classroom Availability
                </a>
                <a href="<?= BASE_URL ?>teacher/report_problem.php" class="btn btn-outline-warning text-dark text-start py-2 px-3">
                    <i class="fa-solid fa-bullhorn me-2"></i>Report Classroom Facility Issue
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

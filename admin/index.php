<?php
/**
 * Administrator Centralized Analytics Dashboard
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
ensure_cr_schema_ready();
$pdo = getDBConnection();

// Aggregate Queries for Summary Statistics
$totalRooms = $pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
$activeRooms = $pdo->query("SELECT COUNT(*) FROM classrooms WHERE status = 'active'")->fetchColumn();
$maintRooms = $pdo->query("SELECT COUNT(*) FROM classrooms WHERE status = 'maintenance'")->fetchColumn();

$pendingBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$activeComplaints = $pdo->query("SELECT COUNT(*) FROM problems WHERE status IN ('Reported', 'Assigned', 'In Progress')")->fetchColumn();
$resolvedComplaints = $pdo->query("SELECT COUNT(*) FROM problems WHERE status = 'Resolved'")->fetchColumn();

$totalSchedules = $pdo->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Fetch Pending Bookings requiring approval
$stmtPending = $pdo->query("
    SELECT b.*, u.name as teacher_name, u.email as teacher_email, u.role as requester_role,
           COALESCE(b.cr_batch, u.cr_batch) as req_batch,
           COALESCE(b.cr_section, u.cr_section) as req_section,
           r.room_number, r.building 
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN classrooms r ON b.classroom_id = r.id
    WHERE b.status = 'pending'
    ORDER BY b.date ASC, b.start_time ASC
    LIMIT 5
");
$pendingList = $stmtPending->fetchAll();

// Fetch Recent Problem Reports
$stmtProblems = $pdo->query("
    SELECT p.*, r.room_number, r.building, u.name as reporter_name, m.name as assigned_name
    FROM problems p
    JOIN classrooms r ON p.classroom_id = r.id
    JOIN users u ON p.reported_by = u.id
    LEFT JOIN users m ON p.assigned_to = m.id
    ORDER BY p.created_at DESC
    LIMIT 5
");
$problemList = $stmtProblems->fetchAll();

// Fetch Today's Classes
$todayDay = date('l');
$stmtToday = $pdo->prepare("
    SELECT s.*, c.course_code, c.course_name, u.name as teacher_name, r.room_number, sec.section_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN users u ON s.teacher_id = u.id
    JOIN classrooms r ON s.classroom_id = r.id
    JOIN sections sec ON s.section_id = sec.id
    WHERE s.day = ?
    ORDER BY s.start_time ASC
");
$stmtToday->execute([$todayDay]);
$todayClasses = $stmtToday->fetchAll();

$pageTitle = 'Administrator Command Center';
$pageSubtitle = 'Real-time overview of classrooms, schedules, booking approvals, and maintenance';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- KPI Summary Cards -->
<div class="row g-4 mb-4">
    <!-- Classrooms Card -->
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val"><?= $totalRooms ?></div>
                <div class="stat-label">Total Classrooms</div>
                <div class="small text-muted mt-1">
                    <span class="text-success fw-bold"><?= $activeRooms ?></span> Active &bull; 
                    <span class="text-danger fw-bold"><?= $maintRooms ?></span> Maintenance
                </div>
            </div>
            <div class="stat-icon bg-icon-primary">
                <i class="fa-solid fa-door-open"></i>
            </div>
        </div>
    </div>

    <!-- Pending Bookings Card -->
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-warning-emphasis"><?= $pendingBookings ?></div>
                <div class="stat-label">Pending Bookings</div>
                <div class="small text-muted mt-1">
                    <a href="<?= BASE_URL ?>admin/bookings.php" class="text-decoration-none">Review requests &rarr;</a>
                </div>
            </div>
            <div class="stat-icon bg-icon-warning">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>
    </div>

    <!-- Active Complaints Card -->
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-danger"><?= $activeComplaints ?></div>
                <div class="stat-label">Open Maintenance Issues</div>
                <div class="small text-muted mt-1">
                    <span class="text-success"><?= $resolvedComplaints ?></span> Resolved to date
                </div>
            </div>
            <div class="stat-icon bg-icon-danger">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
        </div>
    </div>

    <!-- Total Weekly Schedules Card -->
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-info"><?= $totalSchedules ?></div>
                <div class="stat-label">Routine Time Slots</div>
                <div class="small text-muted mt-1">
                    <span class="text-dark fw-bold"><?= count($todayClasses) ?></span> scheduled for today (<?= $todayDay ?>)
                </div>
            </div>
            <div class="stat-icon bg-icon-info">
                <i class="fa-solid fa-calendar-week"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Pending Room Bookings Approval Section -->
    <div class="col-lg-7">
        <div class="card card-modern">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>Pending Booking Requests
                </h5>
                <a href="<?= BASE_URL ?>admin/bookings.php" class="btn btn-sm btn-outline-primary">View All Bookings</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($pendingList)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-solid fa-circle-check fs-2 text-success opacity-50 mb-2"></i>
                        <p class="small mb-0">No pending room requests! All applications have been reviewed.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Requested By</th>
                                    <th>Classroom</th>
                                    <th>Date &amp; Time</th>
                                    <th>Purpose</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingList as $b): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small"><?= htmlspecialchars($b['teacher_name']) ?></div>
                                            <div class="text-muted" style="font-size:0.75rem;">
                                                <?= $b['requester_role'] === 'student' ? 'CR' . ($b['req_batch'] ? ' &bull; ' . htmlspecialchars($b['req_batch']) . ($b['req_section'] ? ' (' . htmlspecialchars($b['req_section']) . ')' : '') : '') : htmlspecialchars($b['teacher_email']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <?= htmlspecialchars($b['room_number']) ?>
                                            </span>
                                            <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($b['building']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-medium"><?= date('M d, Y', strtotime($b['date'])) ?></div>
                                            <div class="text-muted" style="font-size:0.75rem;"><?= format_time($b['start_time']) ?> - <?= format_time($b['end_time']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small text-truncate" style="max-width: 140px;" title="<?= htmlspecialchars($b['purpose']) ?>">
                                                <?= htmlspecialchars($b['purpose']) ?>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>admin/bookings.php?action=review&id=<?= $b['id'] ?>" class="btn btn-sm btn-primary">
                                                Review
                                            </a>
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

    <!-- Active Maintenance Tickets Section -->
    <div class="col-lg-5">
        <div class="card card-modern">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Classroom Issues
                </h5>
                <a href="<?= BASE_URL ?>admin/problems.php" class="btn btn-sm btn-outline-danger">Manage All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($problemList)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-solid fa-thumbs-up fs-2 text-success opacity-50 mb-2"></i>
                        <p class="small mb-0">No active maintenance problems reported.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($problemList as $prob): ?>
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <span class="fw-bold small text-dark">
                                        <?= htmlspecialchars($prob['room_number']) ?> &bull; <?= htmlspecialchars($prob['category']) ?>
                                    </span>
                                    <div>
                                        <?= get_priority_badge($prob['priority']) ?>
                                        <?= get_status_badge($prob['status']) ?>
                                    </div>
                                </div>
                                <p class="small text-muted mb-2 text-truncate"><?= htmlspecialchars($prob['description']) ?></p>
                                <div class="d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                                    <span class="text-secondary">By: <?= htmlspecialchars($prob['reporter_name']) ?></span>
                                    <span>Assignee: <strong><?= htmlspecialchars($prob['assigned_name'] ?? 'Unassigned') ?></strong></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Today's Schedule Overview -->
<div class="card card-modern">
    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-calendar-day text-primary me-2"></i>Today's Class Schedule (<?= $todayDay ?>)
            </h5>
            <small class="text-muted">Live classes currently scheduled across all campus departments</small>
        </div>
        <a href="<?= BASE_URL ?>admin/schedules.php" class="btn btn-sm btn-primary">
            <i class="fa-solid fa-plus me-1"></i>Add Schedule Slot
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($todayClasses)): ?>
            <div class="p-5 text-center text-muted">
                <i class="fa-solid fa-bed fs-1 text-secondary opacity-50 mb-2"></i>
                <h6>No classes scheduled for today</h6>
                <p class="small mb-0">It's a free day or regular classes haven't been assigned for <?= $todayDay ?>.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Time Window</th>
                            <th>Course</th>
                            <th>Classroom</th>
                            <th>Section / Batch</th>
                            <th>Faculty Teacher</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $currentTime = date('H:i:s');
                        foreach ($todayClasses as $slot): 
                            $isOngoing = ($currentTime >= $slot['start_time'] && $currentTime <= $slot['end_time']);
                        ?>
                            <tr class="<?= $isOngoing ? 'table-primary' : '' ?>">
                                <td>
                                    <div class="fw-bold small"><?= format_time($slot['start_time']) ?> - <?= format_time($slot['end_time']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-dark"><?= htmlspecialchars($slot['course_code']) ?></span>
                                    <span class="small ms-1 fw-medium text-dark"><?= htmlspecialchars($slot['course_name']) ?></span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($slot['room_number']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($slot['section_name']) ?></span>
                                </td>
                                <td>
                                    <span class="small text-secondary"><?= htmlspecialchars($slot['teacher_name']) ?></span>
                                </td>
                                <td>
                                    <?php if ($isOngoing): ?>
                                        <span class="badge bg-success"><i class="fa-solid fa-circle-dot me-1 fa-beat"></i>Ongoing</span>
                                    <?php elseif ($currentTime < $slot['start_time']): ?>
                                        <span class="badge bg-light text-secondary border">Upcoming</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

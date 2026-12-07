<?php
/**
 * Teacher Personal Weekly Timetable
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('teacher');
$user = current_user();
$pdo = getDBConnection();

$stmt = $pdo->prepare("
    SELECT s.*, c.course_code, c.course_name, c.credit, r.room_number, r.building, sec.section_name, sec.batch
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN classrooms r ON s.classroom_id = r.id
    JOIN sections sec ON s.section_id = sec.id
    WHERE s.teacher_id = ?
    ORDER BY FIELD(s.day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), s.start_time ASC
");
$stmt->execute([$user['id']]);
$allSlots = $stmt->fetchAll();

// Group by Day
$scheduleByDay = [
    'Monday' => [],
    'Tuesday' => [],
    'Wednesday' => [],
    'Thursday' => [],
    'Friday' => [],
    'Saturday' => [],
    'Sunday' => []
];

foreach ($allSlots as $s) {
    $scheduleByDay[$s['day']][] = $s;
}

$pageTitle = 'Personal Class Routine';
$pageSubtitle = 'Weekly teaching schedule and assigned classroom allocations';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <?php foreach ($scheduleByDay as $day => $slots): ?>
        <div class="col-lg-6">
            <div class="card card-modern border-0 h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <span class="badge bg-primary me-2"><?= substr($day, 0, 3) ?></span><?= $day ?>
                    </h6>
                    <span class="text-muted small"><?= count($slots) ?> <?= count($slots) === 1 ? 'Class' : 'Classes' ?></span>
                </div>
                <div class="card-body p-3">
                    <?php if (empty($slots)): ?>
                        <div class="p-3 text-center text-muted small bg-light rounded-3">
                            No classes scheduled
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($slots as $sl): ?>
                                <div class="timetable-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-primary small">
                                            <i class="fa-regular fa-clock me-1"></i><?= format_time($sl['start_time']) ?> - <?= format_time($sl['end_time']) ?>
                                        </span>
                                        <span class="badge bg-white text-dark border"><?= htmlspecialchars($sl['room_number']) ?></span>
                                    </div>
                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($sl['course_name']) ?> (<?= htmlspecialchars($sl['course_code']) ?>)</div>
                                    <div class="text-muted d-flex justify-content-between align-items-center mt-1" style="font-size: 0.75rem;">
                                        <span><i class="fa-solid fa-users me-1"></i><?= htmlspecialchars($sl['section_name']) ?></span>
                                        <span><i class="fa-solid fa-building me-1"></i><?= htmlspecialchars($sl['building']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Student Class Routine / Weekly Schedule
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$pdo = getDBConnection();

$sections = $pdo->query("SELECT * FROM sections ORDER BY section_name ASC")->fetchAll();
$selectedSection = (int)($_GET['section_id'] ?? ($sections[0]['id'] ?? 1));

$stmt = $pdo->prepare("
    SELECT s.*, c.course_code, c.course_name, c.credit, r.room_number, r.building, u.name as teacher_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN classrooms r ON s.classroom_id = r.id
    JOIN users u ON s.teacher_id = u.id
    WHERE s.section_id = ?
    ORDER BY FIELD(s.day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), s.start_time ASC
");
$stmt->execute([$selectedSection]);
$allSlots = $stmt->fetchAll();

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

$pageTitle = 'Weekly Class Routine';
$pageSubtitle = 'Departmental timetable schedules organized by academic days and time windows';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Section Selector -->
<div class="card card-modern border-0 p-3 mb-4">
    <form method="GET" class="d-flex align-items-center gap-3">
        <label class="fw-bold small text-secondary mb-0"><i class="fa-solid fa-users me-1"></i>Select Batch / Section:</label>
        <select name="section_id" class="form-select form-select-sm" style="max-width: 320px;" onchange="this.form.submit()">
            <?php foreach ($sections as $sec): ?>
                <option value="<?= $sec['id'] ?>" <?= $selectedSection === (int)$sec['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sec['section_name']) ?> (<?= htmlspecialchars($sec['batch']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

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
                                        <span><i class="fa-solid fa-chalkboard-user me-1"></i><?= htmlspecialchars($sl['teacher_name']) ?></span>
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

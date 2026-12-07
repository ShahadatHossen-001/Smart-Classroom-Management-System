<?php
/**
 * Class Schedule Management with Automated Conflict Detection
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = getDBConnection();

$error = '';
$success = '';

// Handle Delete
if (isset($_GET['delete_id'])) {
    $delId = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ?");
    $stmt->execute([$delId]);
    $_SESSION['flash_success'] = 'Schedule entry removed.';
    header('Location: ' . BASE_URL . 'admin/schedules.php');
    exit;
}

// Handle Add / Edit Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_schedule'])) {
    $scheduleId = !empty($_POST['schedule_id']) ? (int)$_POST['schedule_id'] : null;
    $courseId = (int)($_POST['course_id'] ?? 0);
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $classroomId = (int)($_POST['classroom_id'] ?? 0);
    $sectionId = (int)($_POST['section_id'] ?? 0);
    $day = $_POST['day'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';

    $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    if (!$courseId || !$teacherId || !$classroomId || !$sectionId || !in_array($day, $validDays) || empty($startTime) || empty($endTime)) {
        $error = 'Please complete all required schedule parameters.';
    } elseif ($startTime >= $endTime) {
        $error = 'Start time must be strictly earlier than end time.';
    } else {
        // Run Conflict Detection Engine (Checks Room, Teacher, and Section overlaps)
        $conflict = check_schedule_conflict($classroomId, $teacherId, $sectionId, $day, $startTime, $endTime, $scheduleId);

        if ($conflict['has_conflict']) {
            $error = '<strong>Conflict Detected:</strong> ' . $conflict['reason'];
        } else {
            try {
                if ($scheduleId) {
                    $stmt = $pdo->prepare("
                        UPDATE schedules 
                        SET course_id = ?, teacher_id = ?, classroom_id = ?, section_id = ?, day = ?, start_time = ?, end_time = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$courseId, $teacherId, $classroomId, $sectionId, $day, $startTime, $endTime, $scheduleId]);
                    $_SESSION['flash_success'] = 'Class schedule updated successfully without conflicts!';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO schedules (course_id, teacher_id, classroom_id, section_id, day, start_time, end_time)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$courseId, $teacherId, $classroomId, $sectionId, $day, $startTime, $endTime]);
                    
                    // Trigger notification to the assigned teacher
                    create_notification(
                        $teacherId, 
                        "New class schedule assigned: {$day} " . format_time($startTime) . " - " . format_time($endTime), 
                        'schedule', 
                        'teacher/schedule.php'
                    );

                    $_SESSION['flash_success'] = 'New class routine slot successfully booked without conflicts!';
                }
                header('Location: ' . BASE_URL . 'admin/schedules.php');
                exit;
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch reference data for dropdowns
$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code ASC")->fetchAll();
$teachers = $pdo->query("SELECT id, name, department FROM users WHERE role = 'teacher' ORDER BY name ASC")->fetchAll();
$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY room_number ASC")->fetchAll();
$sections = $pdo->query("SELECT * FROM sections ORDER BY section_name ASC")->fetchAll();

// Optional filters
$filterDay = $_GET['day'] ?? '';
$filterRoom = (int)($_GET['room_id'] ?? 0);
$filterSection = (int)($_GET['section_id'] ?? 0);

$query = "
    SELECT s.*, c.course_code, c.course_name, u.name as teacher_name, r.room_number, r.building, sec.section_name, sec.batch
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN users u ON s.teacher_id = u.id
    JOIN classrooms r ON s.classroom_id = r.id
    JOIN sections sec ON s.section_id = sec.id
    WHERE 1=1
";
$params = [];

if (!empty($filterDay)) {
    $query .= " AND s.day = ?";
    $params[] = $filterDay;
}
if ($filterRoom) {
    $query .= " AND s.classroom_id = ?";
    $params[] = $filterRoom;
}
if ($filterSection) {
    $query .= " AND s.section_id = ?";
    $params[] = $filterSection;
}

$query .= " ORDER BY FIELD(s.day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), s.start_time ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$schedules = $stmt->fetchAll();

$pageTitle = 'Class Schedule Management';
$pageSubtitle = 'Manage timetable routines with automated conflict prevention for rooms, teachers, and sections';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter Bar & Add Button -->
<div class="card card-modern mb-4 p-3 border-0">
    <div class="row g-3 align-items-center justify-content-between">
        <div class="col-lg-8">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-auto">
                    <span class="small fw-bold text-secondary"><i class="fa-solid fa-filter me-1"></i>Filter:</span>
                </div>
                <div class="col-auto">
                    <select name="day" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Days</option>
                        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                            <option value="<?= $d ?>" <?= $filterDay === $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <select name="room_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Rooms</option>
                        <?php foreach ($classrooms as $cr): ?>
                            <option value="<?= $cr['id'] ?>" <?= $filterRoom === (int)$cr['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cr['room_number']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <select name="section_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Sections</option>
                        <?php foreach ($sections as $sec): ?>
                            <option value="<?= $sec['id'] ?>" <?= $filterSection === (int)$sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sec['section_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (!empty($filterDay) || $filterRoom || $filterSection): ?>
                    <div class="col-auto">
                        <a href="<?= BASE_URL ?>admin/schedules.php" class="btn btn-sm btn-light border text-muted">Clear</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        <div class="col-lg-4 text-lg-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal" onclick="resetScheduleForm()">
                <i class="fa-solid fa-plus me-1"></i>Add Schedule Slot
            </button>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger d-flex align-items-center mb-3">
        <i class="fa-solid fa-triangle-exclamation fs-5 me-2"></i>
        <div><?= $error ?></div>
    </div>
<?php endif; ?>

<!-- Schedule List Table -->
<div class="card card-modern border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Day &amp; Time Window</th>
                        <th>Course</th>
                        <th>Classroom</th>
                        <th>Assigned Faculty</th>
                        <th>Student Section</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schedules)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-calendar-xmark fs-2 text-secondary opacity-50 mb-2"></i>
                                <p class="mb-0">No schedule entries found matching the criteria.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($schedules as $s): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-dark mb-1"><?= $s['day'] ?></span>
                                    <div class="fw-bold small text-primary"><?= format_time($s['start_time']) ?> - <?= format_time($s['end_time']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($s['course_name']) ?></div>
                                    <span class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($s['course_code']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark small"><?= htmlspecialchars($s['room_number']) ?></div>
                                    <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($s['building']) ?></span>
                                </td>
                                <td>
                                    <div class="small fw-medium"><?= htmlspecialchars($s['teacher_name']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary border"><?= htmlspecialchars($s['section_name']) ?></span>
                                    <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($s['batch']) ?></div>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary me-1" onclick='editSchedule(<?= json_encode($s) ?>)'>
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="<?= BASE_URL ?>admin/schedules.php?delete_id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this schedule slot?')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold" id="schedModalTitle">Create Schedule Slot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="save_schedule" value="1">
                <input type="hidden" name="schedule_id" id="editScheduleId" value="">

                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 px-3 small rounded-3 mb-4 d-flex align-items-center">
                        <i class="fa-solid fa-shield-halved me-2 fs-5"></i>
                        <div><strong>Automated Conflict Checking:</strong> The system automatically verifies that the room, instructor, and student section are not double-booked before saving.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Course <span class="text-danger">*</span></label>
                            <select name="course_id" id="courseSelect" class="form-select" required>
                                <option value="">-- Choose Course --</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['course_code']) ?> - <?= htmlspecialchars($c['course_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Faculty Teacher <span class="text-danger">*</span></label>
                            <select name="teacher_id" id="teacherSelect" class="form-select" required>
                                <option value="">-- Choose Teacher --</option>
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['department']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Classroom <span class="text-danger">*</span></label>
                            <select name="classroom_id" id="classroomSelect" class="form-select" required>
                                <option value="">-- Choose Classroom --</option>
                                <?php foreach ($classrooms as $cr): ?>
                                    <option value="<?= $cr['id'] ?>" <?= $cr['status'] === 'maintenance' ? 'disabled' : '' ?>>
                                        <?= htmlspecialchars($cr['room_number']) ?> (Cap: <?= $cr['capacity'] ?>, <?= htmlspecialchars($cr['building']) ?>) <?= $cr['status'] === 'maintenance' ? '[Maintenance]' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Student Section / Batch <span class="text-danger">*</span></label>
                            <select name="section_id" id="sectionSelect" class="form-select" required>
                                <option value="">-- Choose Section --</option>
                                <?php foreach ($sections as $sec): ?>
                                    <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['section_name']) ?> (<?= htmlspecialchars($sec['batch']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Day of Week <span class="text-danger">*</span></label>
                            <select name="day" id="daySelect" class="form-select" required>
                                <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                                    <option value="<?= $d ?>"><?= $d ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Start Time <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" id="startTimeInput" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">End Time <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" id="endTimeInput" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Verify &amp; Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetScheduleForm() {
    document.getElementById('schedModalTitle').innerText = 'Create Schedule Slot';
    document.getElementById('editScheduleId').value = '';
    document.getElementById('courseSelect').value = '';
    document.getElementById('teacherSelect').value = '';
    document.getElementById('classroomSelect').value = '';
    document.getElementById('sectionSelect').value = '';
    document.getElementById('daySelect').value = 'Monday';
    document.getElementById('startTimeInput').value = '10:00';
    document.getElementById('endTimeInput').value = '11:30';
}

function editSchedule(s) {
    document.getElementById('schedModalTitle').innerText = 'Edit Schedule Entry';
    document.getElementById('editScheduleId').value = s.id;
    document.getElementById('courseSelect').value = s.course_id;
    document.getElementById('teacherSelect').value = s.teacher_id;
    document.getElementById('classroomSelect').value = s.classroom_id;
    document.getElementById('sectionSelect').value = s.section_id;
    document.getElementById('daySelect').value = s.day;
    document.getElementById('startTimeInput').value = s.start_time.substring(0, 5);
    document.getElementById('endTimeInput').value = s.end_time.substring(0, 5);

    const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

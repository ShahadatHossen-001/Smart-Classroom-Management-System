<?php
/**
 * Classroom Availability Checker (Student View)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_cr();
$user = current_user();
$pdo = getDBConnection();

$selectedDay = $_GET['day'] ?? date('l');
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$startTime = $_GET['start_time'] ?? date('H:00');
$endTime = $_GET['end_time'] ?? date('H:00', strtotime('+1 hour'));

// Fetch all classrooms
$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY building ASC, room_number ASC")->fetchAll();

$availabilityList = [];
foreach ($classrooms as $cr) {
    $statusInfo = get_room_availability($cr['id'], $selectedDay, $startTime, $endTime, $selectedDate);
    $cr['availability_status'] = $statusInfo['status'];
    $cr['availability_details'] = $statusInfo['details'];
    $availabilityList[] = $cr;
}

$pageTitle = 'Available Classrooms (CR)';
$pageSubtitle = 'Locate unoccupied lecture rooms and labs for ' . htmlspecialchars($user['cr_batch']) . ' (' . htmlspecialchars($user['cr_section']) . ')';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Time & Date Filter -->
<div class="card card-modern border-0 p-4 mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Day of Week</label>
            <select name="day" class="form-select">
                <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                    <option value="<?= $d ?>" <?= $selectedDay === $d ? 'selected' : '' ?>><?= $d ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Date</label>
            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Start Time</label>
            <input type="time" name="start_time" class="form-control" value="<?= htmlspecialchars($startTime) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">End Time</label>
            <input type="time" name="end_time" class="form-control" value="<?= htmlspecialchars($endTime) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-magnifying-glass me-1"></i>Search
            </button>
        </div>
    </form>
</div>

<!-- Availability Cards Grid -->
<div class="row g-4">
    <?php foreach ($availabilityList as $r): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card card-modern border-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($r['room_number']) ?></h5>
                            <span class="text-muted small"><?= htmlspecialchars($r['building']) ?> &bull; <?= htmlspecialchars($r['floor']) ?></span>
                        </div>
                        <div>
                            <?php if ($r['availability_status'] === 'available'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="fa-solid fa-circle-check me-1"></i>Free Now
                                </span>
                            <?php elseif ($r['availability_status'] === 'occupied'): ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                    <i class="fa-solid fa-ban me-1"></i>Occupied
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                    <i class="fa-solid fa-screwdriver-wrench me-1"></i>Maintenance
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="bg-light p-2 rounded-3 small mb-3">
                        <span class="text-muted">Status:</span>
                        <strong><?= htmlspecialchars($r['availability_details']) ?></strong>
                    </div>

                    <div class="d-flex justify-content-between text-muted small <?= $r['availability_status'] === 'available' ? 'mb-3' : '' ?>">
                        <span><i class="fa-solid fa-users me-1"></i>Capacity: <strong><?= $r['capacity'] ?> Seats</strong></span>
                        <div class="d-flex gap-2">
                            <?php if ($r['projector']): ?><i class="fa-solid fa-video text-primary" title="Projector"></i><?php endif; ?>
                            <?php if ($r['ac']): ?><i class="fa-solid fa-snowflake text-info" title="AC"></i><?php endif; ?>
                            <?php if ($r['computer']): ?><i class="fa-solid fa-desktop text-secondary" title="PC Lab"></i><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($r['availability_status'] === 'available'): ?>
                        <a href="<?= BASE_URL ?>student/index.php?room_id=<?= $r['id'] ?>&date=<?= urlencode($selectedDate) ?>&start_time=<?= urlencode($startTime) ?>&end_time=<?= urlencode($endTime) ?>#book-classroom" class="btn btn-sm btn-primary w-100">
                            <i class="fa-solid fa-calendar-plus me-1"></i>Book This Room
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

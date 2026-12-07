<?php
/**
 * Automatic Classroom Recommendation Engine
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('teacher');
$user = current_user();

$capacity = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 45;
$date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$day = $_GET['day'] ?? date('l', strtotime($date));
$startTime = $_GET['start_time'] ?? '14:00';
$endTime = $_GET['end_time'] ?? '15:00';

$reqEquipment = [
    'projector' => isset($_GET['projector']) ? 1 : 0,
    'ac' => isset($_GET['ac']) ? 1 : 0,
    'computer' => isset($_GET['computer']) ? 1 : 0,
    'whiteboard' => isset($_GET['whiteboard']) ? 1 : 0,
];

// If first visit without GET, default projector to 1 as in proposal Page 7
if (!isset($_GET['capacity'])) {
    $reqEquipment['projector'] = 1;
}

$recommendations = [];
$searched = isset($_GET['search']);

if ($searched || !isset($_GET['capacity'])) {
    $searched = true;
    $day = date('l', strtotime($date));
    $recommendations = recommend_classrooms($capacity, $day, $startTime, $endTime, $reqEquipment, $date);
}

$pageTitle = 'Smart Classroom Recommender';
$pageSubtitle = 'Automated recommendation engine minimizing seat wastage and ensuring equipment readiness';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Search & Criteria Form -->
<div class="card card-modern border-0 p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i>Classroom Recommendation Engine
        </h5>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" onclick="loadProposalScenario()">
                <i class="fa-solid fa-flask-vial me-1"></i>Load Proposal Scenario (45 seats, Projector)
            </button>
        </div>
    </div>
    <p class="text-muted small mb-4">The recommendation algorithm filters out occupied and maintenance rooms, then ranks available rooms by closest capacity match to preserve large lecture halls for larger batches.</p>

    <form method="GET" id="recomForm">
        <input type="hidden" name="search" value="1">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Class Size (Expected Attendance) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-users"></i></span>
                    <input type="number" name="capacity" id="inputCap" class="form-control" min="1" max="500" value="<?= $capacity ?>" required>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Date <span class="text-danger">*</span></label>
                <input type="date" name="date" id="inputDate" class="form-control" value="<?= htmlspecialchars($date) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Start Time <span class="text-danger">*</span></label>
                <input type="time" name="start_time" id="inputStart" class="form-control" value="<?= htmlspecialchars($startTime) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">End Time <span class="text-danger">*</span></label>
                <input type="time" name="end_time" id="inputEnd" class="form-control" value="<?= htmlspecialchars($endTime) ?>" required>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-semibold mb-2">Required Equipment &amp; Amenities</label>
            <div class="d-flex flex-wrap gap-4 p-3 bg-light rounded-3 border">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="projector" id="recomProjector" value="1" <?= $reqEquipment['projector'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-medium" for="recomProjector"><i class="fa-solid fa-video text-primary me-1"></i>Multimedia Projector</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="ac" id="recomAc" value="1" <?= $reqEquipment['ac'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-medium" for="recomAc"><i class="fa-solid fa-snowflake text-info me-1"></i>Air Conditioner (AC)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="computer" id="recomPc" value="1" <?= $reqEquipment['computer'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-medium" for="recomPc"><i class="fa-solid fa-desktop text-secondary me-1"></i>Computer Lab Facility</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="whiteboard" id="recomBoard" value="1" <?= $reqEquipment['whiteboard'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-medium" for="recomBoard"><i class="fa-solid fa-chalkboard text-dark me-1"></i>Whiteboard</label>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary px-4 py-2">
                <i class="fa-solid fa-magnifying-glass me-2"></i>Find Best Matching Classrooms
            </button>
        </div>
    </form>
</div>

<!-- Recommendation Results Section -->
<div class="card card-modern border-0">
    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-ranking-star text-warning me-2"></i>Ranked Recommendations
            </h5>
            <span class="text-muted small">Target: <strong><?= $capacity ?> students</strong> on <strong><?= date('l, M d', strtotime($date)) ?></strong> (<?= format_time($startTime) ?> - <?= format_time($endTime) ?>)</span>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
            <?= count($recommendations) ?> Suitable Rooms Available
        </span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recommendations)): ?>
            <div class="p-5 text-center text-muted">
                <i class="fa-solid fa-door-closed fs-1 text-secondary opacity-50 mb-3"></i>
                <h6>No matching classrooms available</h6>
                <p class="small mb-0">All suitable rooms are either occupied, under maintenance, or too small for <?= $capacity ?> attendees. Try another time slot or adjusting equipment requirements.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th style="width: 70px;">Rank</th>
                            <th>Classroom</th>
                            <th>Total Capacity</th>
                            <th>Fit Efficiency</th>
                            <th>Facilities</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recommendations as $rec): ?>
                            <tr class="<?= $rec['rank'] === 1 ? 'table-primary bg-opacity-25' : '' ?>">
                                <td>
                                    <div class="rank-badge rank-<?= $rec['rank'] <= 3 ? $rec['rank'] : '2' ?>">
                                        <?= $rec['rank'] ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($rec['room_number']) ?></div>
                                    <span class="text-muted small"><?= htmlspecialchars($rec['building']) ?> &bull; <?= htmlspecialchars($rec['floor']) ?></span>
                                    <?php if ($rec['rank'] === 1): ?>
                                        <span class="badge bg-success ms-2"><i class="fa-solid fa-star me-1"></i>Best Match</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-bold small"><?= $rec['capacity'] ?> Seats</span>
                                </td>
                                <td>
                                    <div class="small">
                                        <span class="text-success fw-bold">+<?= $rec['capacity_diff'] ?> spare seats</span>
                                        <div class="text-muted" style="font-size: 0.72rem;">(<?= round(($capacity / $rec['capacity']) * 100) ?>% occupancy)</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php if ($rec['projector']): ?>
                                            <span class="badge bg-light text-primary border" title="Projector"><i class="fa-solid fa-video me-1"></i>Projector</span>
                                        <?php endif; ?>
                                        <?php if ($rec['ac']): ?>
                                            <span class="badge bg-light text-info border" title="AC"><i class="fa-solid fa-snowflake me-1"></i>AC</span>
                                        <?php endif; ?>
                                        <?php if ($rec['computer']): ?>
                                            <span class="badge bg-light text-secondary border" title="PC Lab"><i class="fa-solid fa-desktop me-1"></i>PC Lab</span>
                                        <?php endif; ?>
                                        <?php if ($rec['whiteboard']): ?>
                                            <span class="badge bg-light text-muted border" title="Whiteboard"><i class="fa-solid fa-chalkboard me-1"></i>Board</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="fa-solid fa-circle-check me-1"></i>Available
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>teacher/booking.php?room_id=<?= $rec['id'] ?>&date=<?= urlencode($date) ?>&start_time=<?= urlencode($startTime) ?>&end_time=<?= urlencode($endTime) ?>&attendance=<?= $capacity ?>" class="btn btn-sm <?= $rec['rank'] === 1 ? 'btn-primary' : 'btn-outline-primary' ?>">
                                        <i class="fa-solid fa-calendar-plus me-1"></i>Book Room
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

<script>
function loadProposalScenario() {
    document.getElementById('inputCap').value = 45;
    document.getElementById('inputStart').value = '14:00';
    document.getElementById('inputEnd').value = '15:00';
    document.getElementById('recomProjector').checked = true;
    document.getElementById('recomAc').checked = false;
    document.getElementById('recomPc').checked = false;
    document.getElementById('recomBoard').checked = false;
    document.getElementById('recomForm').submit();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

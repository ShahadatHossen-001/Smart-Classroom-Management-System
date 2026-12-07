<?php
/**
 * Maintenance Staff Work Queue & Resolution Portal
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('maintenance');
$user = current_user();
$pdo = getDBConnection();

// Handle Status & Resolution Notes Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $problemId = (int)$_POST['problem_id'];
    $newStatus = in_array($_POST['status'], ['Assigned', 'In Progress', 'Resolved']) ? $_POST['status'] : 'In Progress';
    $notes = trim($_POST['resolution_notes'] ?? '');

    // Verify assignment
    $stmt = $pdo->prepare("SELECT p.*, r.room_number FROM problems p JOIN classrooms r ON p.classroom_id = r.id WHERE p.id = ? AND p.assigned_to = ?");
    $stmt->execute([$problemId, $user['id']]);
    $prob = $stmt->fetch();

    if ($prob) {
        $update = $pdo->prepare("UPDATE problems SET status = ?, resolution_notes = ? WHERE id = ?");
        $update->execute([$newStatus, $notes, $problemId]);

        // If marked resolved, notify reporter
        $msg = "Your reported issue for {$prob['room_number']} ({$prob['category']}) has been updated to: {$newStatus} by technician {$user['name']}.";
        if ($notes) {
            $msg .= " Notes: {$notes}";
        }
        create_notification($prob['reported_by'], $msg, 'problem', 'student/complaints.php');

        $_SESSION['flash_success'] = "Ticket #{$problemId} updated to '{$newStatus}' successfully!";
        header('Location: ' . BASE_URL . 'maintenance/index.php');
        exit;
    }
}

// Stats for this maintenance technician
$stmtAssigned = $pdo->prepare("SELECT COUNT(*) FROM problems WHERE assigned_to = ? AND status = 'Assigned'");
$stmtAssigned->execute([$user['id']]);
$countAssigned = $stmtAssigned->fetchColumn();

$stmtProgress = $pdo->prepare("SELECT COUNT(*) FROM problems WHERE assigned_to = ? AND status = 'In Progress'");
$stmtProgress->execute([$user['id']]);
$countProgress = $stmtProgress->fetchColumn();

$stmtResolved = $pdo->prepare("SELECT COUNT(*) FROM problems WHERE assigned_to = ? AND status = 'Resolved'");
$stmtResolved->execute([$user['id']]);
$countResolved = $stmtResolved->fetchColumn();

// Filter
$statusFilter = $_GET['status'] ?? '';
$sql = "
    SELECT p.*, r.room_number, r.building, r.floor, u.name as reporter_name, u.phone as reporter_phone
    FROM problems p
    JOIN classrooms r ON p.classroom_id = r.id
    JOIN users u ON p.reported_by = u.id
    WHERE p.assigned_to = ?
";
$params = [$user['id']];
if (!empty($statusFilter)) {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY FIELD(p.status, 'In Progress', 'Assigned', 'Resolved'), FIELD(p.priority, 'Urgent', 'High', 'Medium', 'Low'), p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$myTasks = $stmt->fetchAll();

$pageTitle = 'Maintenance Technician Work Queue';
$pageSubtitle = 'Manage assigned repairs, update troubleshooting stages, and log resolution notes';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- KPI Cards -->
<div class="row g-4 mb-4">
    <div class="col-sm-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-warning-emphasis"><?= $countAssigned ?></div>
                <div class="stat-label">Pending / Assigned</div>
                <div class="small text-muted mt-1">Awaiting inspection</div>
            </div>
            <div class="stat-icon bg-icon-warning">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-primary"><?= $countProgress ?></div>
                <div class="stat-label">In Progress</div>
                <div class="small text-muted mt-1">Actively being repaired</div>
            </div>
            <div class="stat-icon bg-icon-info">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card card-modern stat-card">
            <div>
                <div class="stat-val text-success"><?= $countResolved ?></div>
                <div class="stat-label">Resolved / Repaired</div>
                <div class="small text-muted mt-1">Completed jobs</div>
            </div>
            <div class="stat-icon bg-icon-success">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= BASE_URL ?>maintenance/index.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-primary' : 'btn-light border' ?>">All Tasks</a>
        <a href="<?= BASE_URL ?>maintenance/index.php?status=Assigned" class="btn btn-sm <?= $statusFilter === 'Assigned' ? 'btn-warning text-dark' : 'btn-light border' ?>">Assigned</a>
        <a href="<?= BASE_URL ?>maintenance/index.php?status=In Progress" class="btn btn-sm <?= $statusFilter === 'In Progress' ? 'btn-info text-white' : 'btn-light border' ?>">In Progress</a>
        <a href="<?= BASE_URL ?>maintenance/index.php?status=Resolved" class="btn btn-sm <?= $statusFilter === 'Resolved' ? 'btn-success' : 'btn-light border' ?>">Resolved</a>
    </div>
</div>

<!-- Task Cards Grid -->
<div class="row g-4">
    <?php if (empty($myTasks)): ?>
        <div class="col-12">
            <div class="card card-modern border-0 p-5 text-center text-muted">
                <i class="fa-regular fa-thumbs-up fs-1 text-success opacity-50 mb-3"></i>
                <h6>No assigned repair tasks found</h6>
                <p class="small mb-0">You have no pending maintenance tickets in this queue.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($myTasks as $t): ?>
            <div class="col-lg-6">
                <div class="card card-modern border-0 h-100 p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-muted small fw-bold">#TKT-<?= $t['id'] ?></span>
                            <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($t['room_number']) ?> &bull; <?= htmlspecialchars($t['category']) ?></h5>
                            <span class="text-muted small"><?= htmlspecialchars($t['building']) ?>, <?= htmlspecialchars($t['floor']) ?></span>
                        </div>
                        <div>
                            <?= get_priority_badge($t['priority']) ?>
                            <?= get_status_badge($t['status']) ?>
                        </div>
                    </div>

                    <div class="bg-light p-3 rounded-3 small border mb-3">
                        <strong class="d-block mb-1 text-dark">Issue Description:</strong>
                        <div class="text-secondary"><?= nl2br(htmlspecialchars($t['description'])) ?></div>
                    </div>

                    <?php if ($t['image']): ?>
                        <div class="mb-3">
                            <a href="<?= UPLOAD_URL . htmlspecialchars($t['image']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="fa-regular fa-image me-1"></i>View Uploaded Defect Photo
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center small text-muted mb-3">
                        <span>Reported by: <strong><?= htmlspecialchars($t['reporter_name']) ?></strong> (<?= htmlspecialchars($t['reporter_phone'] ?: 'N/A') ?>)</span>
                        <span><?= date('M d, Y', strtotime($t['created_at'])) ?></span>
                    </div>

                    <?php if ($t['resolution_notes']): ?>
                        <div class="alert alert-info py-2 px-3 small mb-3 border-0">
                            <strong>Work Log:</strong> <?= htmlspecialchars($t['resolution_notes']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-auto">
                        <button class="btn btn-sm btn-primary" onclick='openUpdateModal(<?= json_encode($t) ?>)'>
                            <i class="fa-solid fa-pen-to-square me-1"></i>Update Progress / Resolve
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Update Status -->
<div class="modal fade" id="updateTaskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold">Update Job Status - #TKT-<span id="modalTktNum"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="problem_id" id="modalProbId" value="">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Repair Stage <span class="text-danger">*</span></label>
                        <select name="status" id="modalStatusSelect" class="form-select" required>
                            <option value="Assigned">Assigned (Waiting for parts / schedule)</option>
                            <option value="In Progress">In Progress (Currently working on site)</option>
                            <option value="Resolved">Resolved (Fixed &amp; Tested OK)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Technician Resolution Remarks</label>
                        <textarea name="resolution_notes" id="modalNotes" class="form-control" rows="3" placeholder="Describe actions taken (e.g. Replaced projector HDMI port, cleaned AC dust filter, replaced fan capacitor)..."></textarea>
                    </div>
                </div>

                <div class="modal-footer py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save Progress</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openUpdateModal(t) {
    document.getElementById('modalTktNum').innerText = t.id;
    document.getElementById('modalProbId').value = t.id;
    document.getElementById('modalStatusSelect').value = t.status;
    document.getElementById('modalNotes').value = t.resolution_notes || '';

    const modal = new bootstrap.Modal(document.getElementById('updateTaskModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

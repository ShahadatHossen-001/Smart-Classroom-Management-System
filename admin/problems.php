<?php
/**
 * Problem Reporting & Complaint Status Management (Admin)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = getDBConnection();

// Handle Ticket Assignment and Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_problem'])) {
    $problemId = (int)$_POST['problem_id'];
    $assignedTo = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
    $status = $_POST['status'] ?? 'Reported';
    $resolutionNotes = trim($_POST['resolution_notes'] ?? '');

    // Get current problem info
    $stmt = $pdo->prepare("SELECT p.*, r.room_number FROM problems p JOIN classrooms r ON p.classroom_id = r.id WHERE p.id = ?");
    $stmt->execute([$problemId]);
    $prob = $stmt->fetch();

    if ($prob) {
        // Auto transition to 'Assigned' if technician chosen and status was 'Reported'
        if ($assignedTo && $status === 'Reported') {
            $status = 'Assigned';
        }

        $stmtUp = $pdo->prepare("
            UPDATE problems 
            SET assigned_to = ?, status = ?, resolution_notes = ? 
            WHERE id = ?
        ");
        $stmtUp->execute([$assignedTo, $status, $resolutionNotes, $problemId]);

        // Send notifications
        if ($assignedTo) {
            create_notification(
                $assignedTo, 
                "You have been assigned to repair {$prob['category']} in {$prob['room_number']}.", 
                'problem', 
                'maintenance/index.php'
            );
        }

        // Notify reporter of status update
        create_notification(
            $prob['reported_by'], 
            "Your report for {$prob['room_number']} ({$prob['category']}) status updated to: {$status}.", 
            'problem', 
            'student/complaints.php'
        );

        $_SESSION['flash_success'] = "Problem ticket #{$problemId} updated successfully.";
        header('Location: ' . BASE_URL . 'admin/problems.php');
        exit;
    }
}

// Fetch maintenance technicians
$technicians = $pdo->query("SELECT id, name, department, phone FROM users WHERE role = 'maintenance' ORDER BY name ASC")->fetchAll();

// Filter
$statusFilter = $_GET['status'] ?? '';
$sql = "
    SELECT p.*, r.room_number, r.building, u.name as reporter_name, u.role as reporter_role, u.email as reporter_email, m.name as tech_name
    FROM problems p
    JOIN classrooms r ON p.classroom_id = r.id
    JOIN users u ON p.reported_by = u.id
    LEFT JOIN users m ON p.assigned_to = m.id
    WHERE 1=1
";
$params = [];
if (!empty($statusFilter)) {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY FIELD(p.status, 'Reported', 'Assigned', 'In Progress', 'Resolved'), p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$problems = $stmt->fetchAll();

$pageTitle = 'Classroom Maintenance & Complaints';
$pageSubtitle = 'Monitor facility issues, assign staff technicians, and track the resolution pipeline';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter Pills -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= BASE_URL ?>admin/problems.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-primary' : 'btn-light border' ?>">All Tickets</a>
        <a href="<?= BASE_URL ?>admin/problems.php?status=Reported" class="btn btn-sm <?= $statusFilter === 'Reported' ? 'btn-primary' : 'btn-light border' ?>">Reported</a>
        <a href="<?= BASE_URL ?>admin/problems.php?status=Assigned" class="btn btn-sm <?= $statusFilter === 'Assigned' ? 'btn-warning text-dark' : 'btn-light border' ?>">Assigned</a>
        <a href="<?= BASE_URL ?>admin/problems.php?status=In Progress" class="btn btn-sm <?= $statusFilter === 'In Progress' ? 'btn-info text-white' : 'btn-light border' ?>">In Progress</a>
        <a href="<?= BASE_URL ?>admin/problems.php?status=Resolved" class="btn btn-sm <?= $statusFilter === 'Resolved' ? 'btn-success' : 'btn-light border' ?>">Resolved</a>
    </div>
</div>

<div class="card card-modern border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Ticket ID</th>
                        <th>Classroom</th>
                        <th>Issue Category</th>
                        <th>Description</th>
                        <th>Reported By</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Assignee</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($problems)): ?>
                        <tr><td colspan="9" class="text-center py-5 text-muted">No maintenance tickets found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($problems as $p): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold small text-dark">#TKT-<?= $p['id'] ?></span>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= date('M d, H:i', strtotime($p['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark small"><?= htmlspecialchars($p['room_number']) ?></div>
                                    <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($p['building']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary border"><?= htmlspecialchars($p['category']) ?></span>
                                </td>
                                <td>
                                    <div class="small text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($p['description']) ?>">
                                        <?= htmlspecialchars($p['description']) ?>
                                    </div>
                                    <?php if ($p['image']): ?>
                                        <a href="<?= UPLOAD_URL . htmlspecialchars($p['image']) ?>" target="_blank" class="small text-primary text-decoration-none">
                                            <i class="fa-solid fa-paperclip me-1"></i>View Photo
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= htmlspecialchars($p['reporter_name']) ?></div>
                                    <span class="text-muted" style="font-size:0.72rem;"><?= ucfirst($p['reporter_role']) ?></span>
                                </td>
                                <td>
                                    <?= get_priority_badge($p['priority']) ?>
                                </td>
                                <td>
                                    <?= get_status_badge($p['status']) ?>
                                </td>
                                <td>
                                    <?php if ($p['tech_name']): ?>
                                        <span class="badge bg-light text-dark border">
                                            <i class="fa-solid fa-user-gear me-1 text-primary"></i><?= htmlspecialchars($p['tech_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-danger small fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary" onclick='openProblemModal(<?= json_encode($p) ?>)'>
                                        Manage
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Manage Ticket Modal -->
<div class="modal fade" id="problemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold">Manage Ticket #<span id="ticketIdSpan"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_problem" value="1">
                <input type="hidden" name="problem_id" id="modalProbId" value="">

                <div class="modal-body p-4">
                    <div class="card bg-light border-0 p-3 mb-3 small">
                        <div class="mb-1"><strong>Classroom:</strong> <span id="modalProbRoom"></span></div>
                        <div class="mb-1"><strong>Category:</strong> <span id="modalProbCat"></span></div>
                        <div class="mb-1"><strong>Details:</strong> <span id="modalProbDesc" class="text-muted"></span></div>
                        <div><strong>Reported By:</strong> <span id="modalProbReporter"></span></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Assign Technician</label>
                        <select name="assigned_to" id="modalTechSelect" class="form-select">
                            <option value="">-- Choose Maintenance Staff --</option>
                            <?php foreach ($technicians as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['phone'] ?: 'No Phone') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Resolution Status <span class="text-danger">*</span></label>
                        <select name="status" id="modalStatusSelect" class="form-select" required>
                            <option value="Reported">Reported (New)</option>
                            <option value="Assigned">Assigned</option>
                            <option value="In Progress">In Progress (Under Repair)</option>
                            <option value="Resolved">Resolved (Completed)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Resolution / Technician Notes</label>
                        <textarea name="resolution_notes" id="modalNotes" class="form-control" rows="3" placeholder="Enter findings, parts replaced, or completion notes..."></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Update Ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openProblemModal(p) {
    document.getElementById('ticketIdSpan').innerText = p.id;
    document.getElementById('modalProbId').value = p.id;
    document.getElementById('modalProbRoom').innerText = p.room_number + ' (' + p.building + ')';
    document.getElementById('modalProbCat').innerText = p.category + ' (' + p.priority + ' Priority)';
    document.getElementById('modalProbDesc').innerText = p.description;
    document.getElementById('modalProbReporter').innerText = p.reporter_name + ' (' + p.reporter_role + ')';
    document.getElementById('modalTechSelect').value = p.assigned_to || '';
    document.getElementById('modalStatusSelect').value = p.status;
    document.getElementById('modalNotes').value = p.resolution_notes || '';

    const modal = new bootstrap.Modal(document.getElementById('problemModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

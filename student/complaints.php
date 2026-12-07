<?php
/**
 * Complaint Status Tracking (Student View)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = getDBConnection();

$stmt = $pdo->prepare("
    SELECT p.*, r.room_number, r.building, m.name as tech_name, m.phone as tech_phone
    FROM problems p
    JOIN classrooms r ON p.classroom_id = r.id
    LEFT JOIN users m ON p.assigned_to = m.id
    WHERE p.reported_by = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$user['id']]);
$problems = $stmt->fetchAll();

$pageTitle = 'Complaint Status Tracking';
$pageSubtitle = 'Monitor the resolution stages of your reported classroom issues';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold mb-0 text-dark">Track Your Reports</h5>
        <span class="text-muted small">Total: <?= count($problems) ?> submitted tickets</span>
    </div>
    <a href="<?= BASE_URL ?>student/report_problem.php" class="btn btn-danger btn-sm">
        <i class="fa-solid fa-plus me-1"></i>Report Issue
    </a>
</div>

<?php if (empty($problems)): ?>
    <div class="card card-modern border-0 p-5 text-center text-muted">
        <i class="fa-regular fa-circle-check fs-1 text-success opacity-50 mb-3"></i>
        <h6>No complaints on file</h6>
        <p class="small mb-0">You have not submitted any maintenance tickets yet.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($problems as $p): ?>
            <div class="col-lg-6">
                <div class="card card-modern border-0 h-100 p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="fw-bold small text-muted">#TKT-<?= $p['id'] ?></span>
                            <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($p['room_number']) ?> &bull; <?= htmlspecialchars($p['category']) ?></h5>
                            <span class="text-muted small"><?= htmlspecialchars($p['building']) ?></span>
                        </div>
                        <div>
                            <?= get_priority_badge($p['priority']) ?>
                            <?= get_status_badge($p['status']) ?>
                        </div>
                    </div>

                    <p class="small text-secondary mb-3 bg-light p-3 rounded-3 border">
                        <?= nl2br(htmlspecialchars($p['description'])) ?>
                    </p>

                    <?php if ($p['image']): ?>
                        <div class="mb-3">
                            <a href="<?= UPLOAD_URL . htmlspecialchars($p['image']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="fa-regular fa-image me-1"></i>View Attached Photo
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Resolution Pipeline Stepper -->
                    <div class="pipeline-stepper">
                        <?php 
                        $statusMap = ['Reported' => 1, 'Assigned' => 2, 'In Progress' => 3, 'Resolved' => 4];
                        $currLevel = $statusMap[$p['status']] ?? 1;
                        ?>
                        <div class="pipeline-step <?= $currLevel >= 1 ? ($currLevel > 1 ? 'completed' : 'active') : '' ?>">
                            <div class="step-node"><i class="fa-solid <?= $currLevel > 1 ? 'fa-check' : 'fa-flag' ?>"></i></div>
                            <span class="step-label">Reported</span>
                        </div>
                        <div class="pipeline-step <?= $currLevel >= 2 ? ($currLevel > 2 ? 'completed' : 'active') : '' ?>">
                            <div class="step-node"><i class="fa-solid <?= $currLevel > 2 ? 'fa-check' : 'fa-user-check' ?>"></i></div>
                            <span class="step-label">Assigned</span>
                        </div>
                        <div class="pipeline-step <?= $currLevel >= 3 ? ($currLevel > 3 ? 'completed' : 'active') : '' ?>">
                            <div class="step-node"><i class="fa-solid <?= $currLevel > 3 ? 'fa-check' : 'fa-screwdriver-wrench' ?>"></i></div>
                            <span class="step-label">In Progress</span>
                        </div>
                        <div class="pipeline-step <?= $currLevel >= 4 ? 'completed' : '' ?>">
                            <div class="step-node"><i class="fa-solid fa-circle-check"></i></div>
                            <span class="step-label">Resolved</span>
                        </div>
                    </div>

                    <div class="border-top pt-3 mt-3 d-flex justify-content-between align-items-center small">
                        <div>
                            <?php if ($p['tech_name']): ?>
                                <span class="text-muted">Assigned Technician:</span> <strong><?= htmlspecialchars($p['tech_name']) ?></strong>
                            <?php else: ?>
                                <span class="text-muted">Awaiting Admin Assignment</span>
                            <?php endif; ?>
                        </div>
                        <span class="text-muted"><?= date('M d, Y', strtotime($p['created_at'])) ?></span>
                    </div>

                    <?php if ($p['resolution_notes']): ?>
                        <div class="alert alert-success mt-3 mb-0 py-2 px-3 small border-0">
                            <strong>Technician Resolution Note:</strong> <?= htmlspecialchars($p['resolution_notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

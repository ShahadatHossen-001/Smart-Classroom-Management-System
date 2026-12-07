<?php
/**
 * User Notifications Center
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();
$pdo = getDBConnection();

// Handle Mark All as Read
if (isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $_SESSION['flash_success'] = 'All notifications marked as read.';
    header('Location: ' . BASE_URL . 'notifications.php');
    exit;
}

// Fetch all notifications for user
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notification Center';
$pageSubtitle = 'Stay informed on schedule changes, booking approvals, and complaint tickets';

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold mb-1">Your Notifications</h5>
        <span class="text-muted small">Total: <?= count($notifications) ?> notifications</span>
    </div>
    <?php if (!empty($notifications)): ?>
        <form method="POST">
            <button type="submit" name="mark_all_read" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-check-double me-1"></i>Mark All as Read
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="card card-modern border-0">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="p-5 text-center text-muted">
                <i class="fa-regular fa-bell-slash fs-1 mb-3 text-secondary opacity-50"></i>
                <h6>No notifications found</h6>
                <p class="small mb-0">You're all caught up! System updates and alerts will appear here.</p>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item p-3 d-flex align-items-start justify-content-between <?= $n['is_read'] ? 'bg-white' : 'bg-light border-start border-primary border-3' ?>">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle p-2 mt-1 <?= $n['type'] === 'booking' ? 'bg-primary-subtle text-primary' : ($n['type'] === 'problem' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info') ?>">
                                <i class="fa-solid <?= $n['type'] === 'booking' ? 'fa-calendar-check' : ($n['type'] === 'problem' ? 'fa-screwdriver-wrench' : 'fa-bell') ?>"></i>
                            </div>
                            <div>
                                <p class="mb-1 text-dark <?= $n['is_read'] ? '' : 'fw-semibold' ?>"><?= htmlspecialchars($n['message']) ?></p>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="text-muted" style="font-size: 0.78rem;">
                                        <i class="fa-regular fa-clock me-1"></i><?= date('F j, Y, g:i A', strtotime($n['created_at'])) ?>
                                    </span>
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;"><?= ucfirst($n['type']) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= BASE_URL . htmlspecialchars($n['link']) ?>" class="btn btn-sm btn-outline-secondary">
                                View <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

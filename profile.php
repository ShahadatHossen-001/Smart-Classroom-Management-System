<?php
/**
 * User Profile & Account Settings
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();
$pdo = getDBConnection();

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($name)) {
        $err = 'Name cannot be empty.';
    } else {
        // Update basic info
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $user['id']]);
        $_SESSION['user_name'] = $name;
        $_SESSION['user_phone'] = $phone;

        // If changing password
        if (!empty($currPassword)) {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $currentHash = $stmt->fetchColumn();

            if (!password_verify($currPassword, $currentHash)) {
                $err = 'Current password is incorrect.';
            } elseif (strlen($newPassword) < 6) {
                $err = 'New password must be at least 6 characters.';
            } elseif ($newPassword !== $confirmPassword) {
                $err = 'New passwords do not match.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$newHash, $user['id']]);
                $msg = 'Profile and password updated successfully!';
            }
        } else {
            $msg = 'Profile details updated successfully!';
        }
    }
    // Refresh user state
    $user = current_user();
}

$pageTitle = 'Account Profile';
$pageSubtitle = 'Manage your contact details and security credentials';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-modern text-center p-4">
            <div class="avatar-badge mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <h5 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h5>
            <div class="mb-3">
                <span class="role-pill <?= htmlspecialchars($user['role']) ?> d-inline-block">
                    <?= ucfirst(htmlspecialchars($user['role'])) ?>
                </span>
                <?php if (is_cr_student($user)): ?>
                    <span class="badge bg-info text-dark ms-1">Class Representative (CR)</span>
                <?php endif; ?>
            </div>
            <hr class="my-3">
            <div class="text-start small">
                <div class="mb-2 text-muted"><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></div>
                <div class="mb-2 text-muted"><strong>Department:</strong> <?= htmlspecialchars($user['department']) ?></div>
                <div class="mb-2 text-muted"><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?: 'Not configured') ?></div>
                <?php if (is_cr_student($user)): ?>
                    <hr class="my-2">
                    <div class="text-primary fw-semibold mb-1"><i class="fa-solid fa-id-badge me-1"></i>CR Assigned Scope</div>
                    <div class="text-muted"><strong>Batch:</strong> <?= htmlspecialchars($user['cr_batch']) ?></div>
                    <div class="text-muted"><strong>Semester:</strong> <?= htmlspecialchars($user['cr_semester']) ?></div>
                    <div class="text-muted"><strong>Section:</strong> <?= htmlspecialchars($user['cr_section']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-modern p-4">
            <h5 class="fw-bold text-dark mb-4">Edit Profile &amp; Security</h5>

            <?php if ($msg): ?>
                <div class="alert alert-success d-flex align-items-center mb-3">
                    <i class="fa-solid fa-circle-check me-2"></i><?= $msg ?>
                </div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="alert alert-danger d-flex align-items-center mb-3">
                    <i class="fa-solid fa-circle-exclamation me-2"></i><?= $err ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Contact Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>" placeholder="+880 17...">
                    </div>
                </div>

                <h6 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-key me-2"></i>Change Password (Optional)</h6>
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Required only if changing password">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

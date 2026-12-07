<?php
/**
 * Student Issue / Defect Reporting
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('student');
$user = current_user();
$pdo = getDBConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_problem'])) {
    $classroomId = (int)($_POST['classroom_id'] ?? 0);
    $category = $_POST['category'] ?? 'Other';
    $priority = $_POST['priority'] ?? 'Medium';
    $description = trim($_POST['description'] ?? '');

    $imageName = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $fileInfo = pathinfo($_FILES['photo']['name']);
        $ext = strtolower($fileInfo['extension'] ?? '');

        if (in_array($ext, $allowedExts)) {
            $imageName = 'prob_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_PATH . $imageName);
        }
    }

    if (!$classroomId || empty($description)) {
        $error = 'Please select a classroom and describe the defect.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO problems (reported_by, classroom_id, category, description, image, priority, status)
                VALUES (?, ?, ?, ?, ?, ?, 'Reported')
            ");
            $stmt->execute([$user['id'], $classroomId, $category, $description, $imageName, $priority]);

            // Notify Admin
            $roomNumber = $pdo->query("SELECT room_number FROM classrooms WHERE id = {$classroomId}")->fetchColumn();
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
            foreach ($admins as $adm) {
                create_notification(
                    $adm['id'], 
                    "New maintenance issue reported for {$roomNumber} ({$category}) by student {$user['name']}.", 
                    'problem', 
                    'admin/problems.php'
                );
            }

            $_SESSION['flash_success'] = 'Your problem report has been submitted! You can track its live repair progress here.';
            header('Location: ' . BASE_URL . 'student/complaints.php');
            exit;
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY building ASC, room_number ASC")->fetchAll();

$pageTitle = 'Report Classroom Issue';
$pageSubtitle = 'Notify the department regarding broken projectors, seating defects, or AC faults';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-modern border-0 p-4">
            <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-bullhorn text-danger me-2"></i>Report Defective Equipment</h5>
            <p class="text-muted small mb-4">Help maintain quality classroom facilities by reporting issues immediately.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="submit_problem" value="1">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Classroom with Problem <span class="text-danger">*</span></label>
                    <select name="classroom_id" class="form-select" required>
                        <option value="">-- Choose Classroom --</option>
                        <?php foreach ($classrooms as $cr): ?>
                            <option value="<?= $cr['id'] ?>">
                                <?= htmlspecialchars($cr['room_number']) ?> (<?= htmlspecialchars($cr['building']) ?>, <?= htmlspecialchars($cr['floor']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Problem Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="Projector">Projector / HDMI Cable</option>
                            <option value="AC">Air Conditioner (AC)</option>
                            <option value="Electrical">Lights / Ceiling Fans / Sockets</option>
                            <option value="Furniture">Broken Chair / Desk / Whiteboard</option>
                            <option value="Cleanliness">Room Cleanliness</option>
                            <option value="Other">Other Facility Issue</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select" required>
                            <option value="Low">Low - Minor issue</option>
                            <option value="Medium" selected>Medium - Normal issue</option>
                            <option value="High">High - Directly disrupts lecture</option>
                            <option value="Urgent">Urgent - Safety / Hazardous</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Detailed Description <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" placeholder="e.g. Projector in Room 302 not displaying an image before lab session..." required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Upload Photo Evidence (Optional)</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <div class="form-text small">Helps maintenance technicians identify required replacement parts quickly.</div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-danger py-2 px-4">
                        <i class="fa-solid fa-paper-plane me-2"></i>Submit Issue
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Classroom Problem Reporting (Faculty)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['teacher', 'student']);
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
        $error = 'Please select a classroom and describe the issue.';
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
                    "New maintenance issue reported for {$roomNumber} ({$category}) by {$user['name']}.", 
                    'problem', 
                    'admin/problems.php'
                );
            }

            $redirectUrl = ($user['role'] === 'teacher') ? BASE_URL . 'teacher/my_problems.php' : BASE_URL . 'student/complaints.php';
            $_SESSION['flash_success'] = 'Classroom problem reported successfully! Our maintenance administration has been notified.';
            header('Location: ' . $redirectUrl);
            exit;
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY building ASC, room_number ASC")->fetchAll();

$pageTitle = 'Report Classroom Issue';
$pageSubtitle = 'Notify maintenance staff about damaged equipment, broken AC, or projector failures';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-modern border-0 p-4">
            <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-bullhorn text-danger me-2"></i>Submit Maintenance Ticket</h5>
            <p class="text-muted small mb-4">Every reported issue is tracked through a transparent resolution pipeline.</p>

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
                        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="Projector">Projector / Audio-Visual</option>
                            <option value="AC">Air Conditioner (AC)</option>
                            <option value="Electrical">Electrical / Lighting / Fans</option>
                            <option value="Furniture">Furniture / Desks / Whiteboard</option>
                            <option value="Cleanliness">Cleanliness &amp; Sanitization</option>
                            <option value="Other">Other Facility Issue</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Urgency / Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select" required>
                            <option value="Low">Low - Minor defect, does not disrupt classes</option>
                            <option value="Medium" selected>Medium - Normal repair request</option>
                            <option value="High">High - Directly affects lecture delivery</option>
                            <option value="Urgent">Urgent - Emergency / Safety issue</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description of Fault <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Describe the symptom (e.g. Projector LED blinking yellow, HDMI cable connector broken, or AC unit not cooling)..." required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Attach Photograph (Optional)</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <div class="form-text small">Accepted formats: JPG, PNG, WEBP (Max 5MB)</div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-danger py-2 px-4">
                        <i class="fa-solid fa-paper-plane me-2"></i>Submit Issue Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

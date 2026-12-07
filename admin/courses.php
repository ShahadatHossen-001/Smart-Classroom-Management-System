<?php
/**
 * Course and Academic Section Management
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = getDBConnection();

$msg = '';
$err = '';

// Handle Course Add/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_course'])) {
    $code = trim($_POST['course_code'] ?? '');
    $name = trim($_POST['course_name'] ?? '');
    $credit = (float)($_POST['credit'] ?? 3.0);

    if (empty($code) || empty($name)) {
        $err = 'Course code and name are required.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, credit) VALUES (?, ?, ?)");
            $stmt->execute([$code, $name, $credit]);
            $_SESSION['flash_success'] = "Course {$code} added successfully!";
            header('Location: ' . BASE_URL . 'admin/courses.php');
            exit;
        } catch (PDOException $e) {
            $err = 'Error adding course: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['delete_course'])) {
    $cid = (int)$_GET['delete_course'];
    $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$cid]);
    $_SESSION['flash_success'] = 'Course removed.';
    header('Location: ' . BASE_URL . 'admin/courses.php');
    exit;
}

// Handle Section Add/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_section'])) {
    $secName = trim($_POST['section_name'] ?? '');
    $batch = trim($_POST['batch'] ?? '');
    $dept = trim($_POST['department'] ?? 'Bioinformatics Engineering');

    if (empty($secName) || empty($batch)) {
        $err = 'Section name and batch are required.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO sections (section_name, batch, department) VALUES (?, ?, ?)");
            $stmt->execute([$secName, $batch, $dept]);
            $_SESSION['flash_success'] = "Section {$secName} added successfully!";
            header('Location: ' . BASE_URL . 'admin/courses.php');
            exit;
        } catch (PDOException $e) {
            $err = 'Error adding section: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['delete_section'])) {
    $sid = (int)$_GET['delete_section'];
    $pdo->prepare("DELETE FROM sections WHERE id = ?")->execute([$sid]);
    $_SESSION['flash_success'] = 'Section removed.';
    header('Location: ' . BASE_URL . 'admin/courses.php');
    exit;
}

$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code ASC")->fetchAll();
$sections = $pdo->query("SELECT * FROM sections ORDER BY section_name ASC")->fetchAll();

$pageTitle = 'Courses & Sections Setup';
$pageSubtitle = 'Configure curriculum courses and student sections for timetable assignment';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($err): ?>
    <div class="alert alert-danger d-flex align-items-center mb-3">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($err) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Courses Section -->
    <div class="col-lg-6">
        <div class="card card-modern border-0">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-book-bookmark text-primary me-2"></i>Academic Courses</h5>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#courseModal">
                    <i class="fa-solid fa-plus me-1"></i>New Course
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Code</th>
                                <th>Course Title</th>
                                <th>Credit</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $c): ?>
                                <tr>
                                    <td><span class="badge bg-dark"><?= htmlspecialchars($c['course_code']) ?></span></td>
                                    <td><span class="small fw-semibold text-dark"><?= htmlspecialchars($c['course_name']) ?></span></td>
                                    <td><span class="small text-muted"><?= $c['credit'] ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>admin/courses.php?delete_course=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this course?')">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Sections Section -->
    <div class="col-lg-6">
        <div class="card card-modern border-0">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-users-line text-info me-2"></i>Student Sections</h5>
                <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#sectionModal">
                    <i class="fa-solid fa-plus me-1"></i>New Section
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Section</th>
                                <th>Batch / Level</th>
                                <th>Department</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sections as $s): ?>
                                <tr>
                                    <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= htmlspecialchars($s['section_name']) ?></span></td>
                                    <td><span class="small fw-semibold text-dark"><?= htmlspecialchars($s['batch']) ?></span></td>
                                    <td><span class="small text-muted"><?= htmlspecialchars($s['department']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>admin/courses.php?delete_section=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this section?')">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add Course -->
<div class="modal fade" id="courseModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold">Add Academic Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="save_course" value="1">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Course Code</label>
                        <input type="text" name="course_code" class="form-control" placeholder="e.g. CSM 2224" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Course Name</label>
                        <input type="text" name="course_name" class="form-control" placeholder="e.g. Internet Programming" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Credits</label>
                        <input type="number" step="0.5" name="credit" class="form-control" value="3.0" required>
                    </div>
                </div>
                <div class="modal-footer py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Add Section -->
<div class="modal fade" id="sectionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold">Add Student Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="save_section" value="1">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Section Name</label>
                        <input type="text" name="section_name" class="form-control" placeholder="e.g. Section A" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Batch / Academic Level</label>
                        <input type="text" name="batch" class="form-control" placeholder="e.g. 2023-24 (Level 2, Sem 2)" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Department</label>
                        <input type="text" name="department" class="form-control" value="Bioinformatics Engineering" required>
                    </div>
                </div>
                <div class="modal-footer py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white">Save Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

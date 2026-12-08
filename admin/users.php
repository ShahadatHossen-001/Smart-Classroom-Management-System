<?php
/**
 * User Accounts, Role & CR Privilege Management
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
ensure_cr_schema_ready();
$pdo = getDBConnection();

$msg = '';
$err = '';

// Handle Assign / Remove CR Privileges for an existing student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cr_action'])) {
    $targetId = (int)($_POST['student_id'] ?? 0);
    $crAction = $_POST['cr_action'];

    $stmtTarget = $pdo->prepare("SELECT id, name, role, department FROM users WHERE id = ? LIMIT 1");
    $stmtTarget->execute([$targetId]);
    $targetUser = $stmtTarget->fetch();

    if (!$targetUser || $targetUser['role'] !== 'student') {
        $err = 'CR privileges can only be assigned to or removed from existing student accounts.';
    } elseif ($crAction === 'remove') {
        $stmtUp = $pdo->prepare("
            UPDATE users
            SET is_cr = 0, cr_department = NULL, cr_batch = NULL, cr_semester = NULL, cr_section = NULL
            WHERE id = ? AND role = 'student'
        ");
        $stmtUp->execute([$targetId]);
        create_notification(
            $targetId,
            'Your Class Representative (CR) privileges have been removed by Administration.',
            'general',
            'student/index.php'
        );
        $_SESSION['flash_success'] = "CR privileges removed from {$targetUser['name']}.";
        header('Location: ' . BASE_URL . 'admin/users.php');
        exit;
    } elseif ($crAction === 'assign') {
        $crDept = trim($_POST['cr_department'] ?? '');
        $crBatch = trim($_POST['cr_batch'] ?? '');
        $crSemester = trim($_POST['cr_semester'] ?? '');
        $crSection = trim($_POST['cr_section'] ?? '');

        if (empty($crDept) || empty($crBatch) || empty($crSemester) || empty($crSection)) {
            $err = 'Department, Batch, Semester, and Section are all required when assigning CR privileges.';
        } else {
            $stmtUp = $pdo->prepare("
                UPDATE users
                SET is_cr = 1, cr_department = ?, cr_batch = ?, cr_semester = ?, cr_section = ?
                WHERE id = ? AND role = 'student'
            ");
            $stmtUp->execute([$crDept, $crBatch, $crSemester, $crSection, $targetId]);
            create_notification(
                $targetId,
                "You have been assigned CR privileges for {$crDept} ({$crBatch}, {$crSemester}, {$crSection}).",
                'general',
                'student/index.php'
            );
            $_SESSION['flash_success'] = "CR privileges assigned to {$targetUser['name']} ({$crBatch} • {$crSection}).";
            header('Location: ' . BASE_URL . 'admin/users.php');
            exit;
        }
    }
}

// Handle Create / Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $userId = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'student';
    $dept = trim($_POST['department'] ?? 'Bioinformatics Engineering');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    $isCr = ($role === 'student' && !empty($_POST['is_cr'])) ? 1 : 0;
    $crDept = $isCr ? trim($_POST['cr_department'] ?? '') : null;
    $crBatch = $isCr ? trim($_POST['cr_batch'] ?? '') : null;
    $crSemester = $isCr ? trim($_POST['cr_semester'] ?? '') : null;
    $crSection = $isCr ? trim($_POST['cr_section'] ?? '') : null;

    $validRoles = ['admin', 'teacher', 'student', 'maintenance'];
    if (empty($name) || empty($email) || !in_array($role, $validRoles, true)) {
        $err = 'Name, email, and valid role are required.';
    } elseif ($isCr && (empty($crDept) || empty($crBatch) || empty($crSemester) || empty($crSection))) {
        $err = 'Please specify Department, Batch, Semester, and Section for CR privileges.';
    } else {
        try {
            if ($userId) {
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET name = ?, email = ?, role = ?, department = ?, phone = ?, password = ?,
                            is_cr = ?, cr_department = ?, cr_batch = ?, cr_semester = ?, cr_section = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $role, $dept, $phone, $hash, $isCr, $crDept, $crBatch, $crSemester, $crSection, $userId]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET name = ?, email = ?, role = ?, department = ?, phone = ?,
                            is_cr = ?, cr_department = ?, cr_batch = ?, cr_semester = ?, cr_section = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $role, $dept, $phone, $isCr, $crDept, $crBatch, $crSemester, $crSection, $userId]);
                }
                $_SESSION['flash_success'] = "User {$name} updated successfully!";
            } else {
                $pass = !empty($password) ? $password : 'password123';
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, department, phone, is_cr, cr_department, cr_batch, cr_semester, cr_section)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $email, $hash, $role, $dept, $phone, $isCr, $crDept, $crBatch, $crSemester, $crSection]);
                $_SESSION['flash_success'] = "User {$name} created successfully! (Default password: {$pass})";
            }
            header('Location: ' . BASE_URL . 'admin/users.php');
            exit;
        } catch (PDOException $e) {
            $err = 'Error saving user: ' . $e->getMessage();
        }
    }
}

// Handle Delete User
if (isset($_GET['delete_user'])) {
    $delId = (int)$_GET['delete_user'];
    $currentUser = current_user();
    if ($delId === (int)$currentUser['id']) {
        $_SESSION['flash_error'] = 'You cannot delete your own account.';
    } else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delId]);
        $_SESSION['flash_success'] = 'User deleted successfully.';
    }
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit;
}

// Optional role/CR filter
$filter = $_GET['filter'] ?? 'all';
$whereSql = '1=1';
if ($filter === 'cr') {
    $whereSql = "role = 'student' AND is_cr = 1";
} elseif (in_array($filter, ['admin', 'teacher', 'student', 'maintenance'], true)) {
    $whereSql = "role = " . $pdo->quote($filter);
}

$users = $pdo->query("
    SELECT * FROM users
    WHERE {$whereSql}
    ORDER BY FIELD(role, 'admin', 'teacher', 'student', 'maintenance'), is_cr DESC, name ASC
")->fetchAll();

$crCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND is_cr = 1")->fetchColumn();

$pageTitle = 'User Accounts & CR Privileges';
$pageSubtitle = 'Manage campus accounts, roles, and assign Class Representative (CR) privileges';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= BASE_URL ?>admin/users.php?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-light border' ?>">All</a>
        <a href="<?= BASE_URL ?>admin/users.php?filter=student" class="btn btn-sm <?= $filter === 'student' ? 'btn-primary' : 'btn-light border' ?>">Students</a>
        <a href="<?= BASE_URL ?>admin/users.php?filter=cr" class="btn btn-sm <?= $filter === 'cr' ? 'btn-info text-dark fw-semibold' : 'btn-light border' ?>">
            <i class="fa-solid fa-id-badge me-1"></i>CRs (<?= $crCount ?>)
        </a>
        <a href="<?= BASE_URL ?>admin/users.php?filter=teacher" class="btn btn-sm <?= $filter === 'teacher' ? 'btn-primary' : 'btn-light border' ?>">Teachers</a>
        <a href="<?= BASE_URL ?>admin/users.php?filter=maintenance" class="btn btn-sm <?= $filter === 'maintenance' ? 'btn-primary' : 'btn-light border' ?>">Maintenance</a>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group" style="max-width: 280px;">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" class="form-control border-start-0" placeholder="Filter users..." data-table-search="#usersTable">
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserForm()">
            <i class="fa-solid fa-user-plus me-1"></i>Add New User
        </button>
    </div>
</div>

<?php if ($err): ?>
    <div class="alert alert-danger d-flex align-items-center mb-3">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($err) ?>
    </div>
<?php endif; ?>

<div class="card card-modern border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="usersTable">
                <thead class="table-light small">
                    <tr>
                        <th>User Name</th>
                        <th>Email / Login</th>
                        <th>Role &amp; CR Status</th>
                        <th>Department / Assigned Scope</th>
                        <th>Contact Phone</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $rowIsCR = ($u['role'] === 'student' && (int)($u['is_cr'] ?? 0) === 1); ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-badge" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                    </div>
                                    <span class="fw-semibold text-dark small"><?= htmlspecialchars($u['name']) ?></span>
                                </div>
                            </td>
                            <td><span class="small text-muted"><?= htmlspecialchars($u['email']) ?></span></td>
                            <td>
                                <span class="role-pill <?= htmlspecialchars($u['role']) ?>" style="font-size: 0.7rem;">
                                    <?= ucfirst(htmlspecialchars($u['role'])) ?>
                                </span>
                                <?php if ($rowIsCR): ?>
                                    <span class="badge bg-info text-dark ms-1" style="font-size: 0.68rem;">
                                        <i class="fa-solid fa-star me-1"></i>CR
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small text-secondary"><?= htmlspecialchars($u['department']) ?></div>
                                <?php if ($rowIsCR): ?>
                                    <div class="text-primary fw-medium" style="font-size: 0.72rem;">
                                        CR: <?= htmlspecialchars($u['cr_department']) ?> &bull;
                                        <?= htmlspecialchars($u['cr_batch']) ?> &bull;
                                        <?= htmlspecialchars($u['cr_semester']) ?> &bull;
                                        <?= htmlspecialchars($u['cr_section']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><span class="small text-muted"><?= htmlspecialchars($u['phone'] ?: 'N/A') ?></span></td>
                            <td class="text-end text-nowrap">
                                <?php if ($u['role'] === 'student'): ?>
                                    <button type="button" class="btn btn-sm <?= $rowIsCR ? 'btn-outline-info text-dark' : 'btn-outline-primary' ?> me-1" onclick='openCRModal(<?= json_encode($u) ?>)' title="<?= $rowIsCR ? 'Edit CR Assignment' : 'Assign CR Privileges' ?>">
                                        <i class="fa-solid fa-id-badge me-1"></i><?= $rowIsCR ? 'Edit CR' : 'Assign CR' ?>
                                    </button>
                                    <?php if ($rowIsCR): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Remove CR privileges from <?= htmlspecialchars($u['name']) ?>?')">
                                            <input type="hidden" name="cr_action" value="remove">
                                            <input type="hidden" name="student_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark me-1" title="Remove CR Privileges">
                                                <i class="fa-solid fa-user-minus"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <button class="btn btn-sm btn-outline-secondary me-1" onclick='editUser(<?= json_encode($u) ?>)' title="Edit User">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <?php if ((int)$u['id'] !== (int)current_user()['id']): ?>
                                    <a href="<?= BASE_URL ?>admin/users.php?delete_user=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete user <?= htmlspecialchars($u['name']) ?>?')" title="Delete User">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Assign / Edit CR Privileges -->
<div class="modal fade" id="crAssignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-badge text-primary me-2"></i>Assign CR Privileges</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="cr_action" value="assign">
                <input type="hidden" name="student_id" id="crStudentId" value="">
                <div class="modal-body p-4">
                    <div class="bg-light p-3 rounded-3 mb-3 small">
                        <div class="fw-bold text-dark" id="crStudentName"></div>
                        <div class="text-muted" id="crStudentEmail"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Assigned Department <span class="text-danger">*</span></label>
                        <input type="text" name="cr_department" id="crDeptInput" class="form-control" required placeholder="e.g. Bioinformatics Engineering">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Batch <span class="text-danger">*</span></label>
                            <input type="text" name="cr_batch" id="crBatchInput" class="form-control" required placeholder="e.g. Batch 04">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Semester <span class="text-danger">*</span></label>
                            <input type="text" name="cr_semester" id="crSemesterInput" class="form-control" required placeholder="e.g. Level 1, Semester 1">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Section <span class="text-danger">*</span></label>
                        <input type="text" name="cr_section" id="crSectionInput" class="form-control" required placeholder="e.g. Section A">
                    </div>
                </div>
                <div class="modal-footer py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Save CR Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Add/Edit User -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold" id="userModalTitle">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="save_user" value="1">
                <input type="hidden" name="user_id" id="editUserId" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="userNameInput" class="form-control" required placeholder="e.g. Dr. John Doe">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="userEmailInput" class="form-control" required placeholder="e.g. john@bau.edu.bd">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
                            <select name="role" id="userRoleSelect" class="form-select" required onchange="toggleUserCRSection()">
                                <option value="teacher">Teacher / Faculty</option>
                                <option value="student">Student</option>
                                <option value="maintenance">Maintenance Staff</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phone</label>
                            <input type="text" name="phone" id="userPhoneInput" class="form-control" placeholder="+880 17...">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Department / Office</label>
                        <input type="text" name="department" id="userDeptInput" class="form-control" value="Dept of CS & Mathematics">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" id="userPassInput" class="form-control" placeholder="Leave blank to keep current / default password123">
                    </div>

                    <!-- Conditional CR Privileges fields when editing/adding a Student -->
                    <div id="userCRBox" class="p-3 bg-light rounded-3 border d-none">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_cr" id="userIsCrCheck" value="1" onchange="toggleCRInputsRequired()">
                            <label class="form-check-label small fw-bold text-dark" for="userIsCrCheck">Grant Class Representative (CR) Privileges</label>
                        </div>
                        <div id="userCRFields" class="d-none mt-2">
                            <div class="mb-2">
                                <input type="text" name="cr_department" id="uCrDept" class="form-control form-control-sm" placeholder="CR Department (e.g. Bioinformatics Engineering)">
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <input type="text" name="cr_batch" id="uCrBatch" class="form-control form-control-sm" placeholder="Batch (e.g. Batch 04)">
                                </div>
                                <div class="col-4">
                                    <input type="text" name="cr_semester" id="uCrSemester" class="form-control form-control-sm" placeholder="Semester (e.g. L-1, S-1)">
                                </div>
                                <div class="col-4">
                                    <input type="text" name="cr_section" id="uCrSection" class="form-control form-control-sm" placeholder="Section (e.g. Section A)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCRModal(u) {
    document.getElementById('crStudentId').value = u.id;
    document.getElementById('crStudentName').innerText = u.name;
    document.getElementById('crStudentEmail').innerText = u.email;
    document.getElementById('crDeptInput').value = u.cr_department || u.department || 'Bioinformatics Engineering';
    document.getElementById('crBatchInput').value = u.cr_batch || 'Batch 04';
    document.getElementById('crSemesterInput').value = u.cr_semester || 'Level 1, Semester 1';
    document.getElementById('crSectionInput').value = u.cr_section || 'Section A';

    const modal = new bootstrap.Modal(document.getElementById('crAssignModal'));
    modal.show();
}

function toggleUserCRSection() {
    const role = document.getElementById('userRoleSelect').value;
    const crBox = document.getElementById('userCRBox');
    if (role === 'student') {
        crBox.classList.remove('d-none');
    } else {
        crBox.classList.add('d-none');
        document.getElementById('userIsCrCheck').checked = false;
        toggleCRInputsRequired();
    }
}

function toggleCRInputsRequired() {
    const checked = document.getElementById('userIsCrCheck').checked;
    const fields = document.getElementById('userCRFields');
    const inputs = ['uCrDept', 'uCrBatch', 'uCrSemester', 'uCrSection'];
    if (checked) {
        fields.classList.remove('d-none');
        inputs.forEach(id => document.getElementById(id).required = true);
    } else {
        fields.classList.add('d-none');
        inputs.forEach(id => document.getElementById(id).required = false);
    }
}

function resetUserForm() {
    document.getElementById('userModalTitle').innerText = 'Add New User';
    document.getElementById('editUserId').value = '';
    document.getElementById('userNameInput').value = '';
    document.getElementById('userEmailInput').value = '';
    document.getElementById('userRoleSelect').value = 'teacher';
    document.getElementById('userPhoneInput').value = '';
    document.getElementById('userDeptInput').value = 'Dept of CS & Mathematics';
    document.getElementById('userPassInput').value = '';
    document.getElementById('userIsCrCheck').checked = false;
    document.getElementById('uCrDept').value = '';
    document.getElementById('uCrBatch').value = '';
    document.getElementById('uCrSemester').value = '';
    document.getElementById('uCrSection').value = '';
    toggleUserCRSection();
    toggleCRInputsRequired();
}

function editUser(u) {
    document.getElementById('userModalTitle').innerText = 'Edit User: ' + u.name;
    document.getElementById('editUserId').value = u.id;
    document.getElementById('userNameInput').value = u.name;
    document.getElementById('userEmailInput').value = u.email;
    document.getElementById('userRoleSelect').value = u.role;
    document.getElementById('userPhoneInput').value = u.phone || '';
    document.getElementById('userDeptInput').value = u.department || '';
    document.getElementById('userPassInput').value = '';

    document.getElementById('userIsCrCheck').checked = (u.role === 'student' && parseInt(u.is_cr || 0, 10) === 1);
    document.getElementById('uCrDept').value = u.cr_department || u.department || '';
    document.getElementById('uCrBatch').value = u.cr_batch || '';
    document.getElementById('uCrSemester').value = u.cr_semester || '';
    document.getElementById('uCrSection').value = u.cr_section || '';

    toggleUserCRSection();
    toggleCRInputsRequired();

    const modal = new bootstrap.Modal(document.getElementById('userModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * User Accounts and Role Management
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = getDBConnection();

$msg = '';
$err = '';

// Handle Create / Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $userId = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'student';
    $dept = trim($_POST['department'] ?? 'Bioinformatics Engineering');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    $validRoles = ['admin', 'teacher', 'student', 'maintenance'];
    if (empty($name) || empty($email) || !in_array($role, $validRoles)) {
        $err = 'Name, email, and valid role are required.';
    } else {
        try {
            if ($userId) {
                // Update
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, department = ?, phone = ?, password = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $dept, $phone, $hash, $userId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, department = ?, phone = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $dept, $phone, $userId]);
                }
                $_SESSION['flash_success'] = "User {$name} updated successfully!";
            } else {
                // Insert
                $pass = !empty($password) ? $password : 'password123';
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, department, phone) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hash, $role, $dept, $phone]);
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

$users = $pdo->query("SELECT * FROM users ORDER BY FIELD(role, 'admin', 'teacher', 'student', 'maintenance'), name ASC")->fetchAll();

$pageTitle = 'User Accounts & Roles';
$pageSubtitle = 'Manage campus accounts, permissions, and roles (Admin, Teacher, Student, Maintenance)';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="input-group" style="max-width: 320px;">
        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
        <input type="text" class="form-control border-start-0" placeholder="Filter users..." data-table-search="#usersTable">
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserForm()">
        <i class="fa-solid fa-user-plus me-1"></i>Add New User
    </button>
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
                        <th>Role</th>
                        <th>Department</th>
                        <th>Contact Phone</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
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
                            </td>
                            <td><span class="small text-secondary"><?= htmlspecialchars($u['department']) ?></span></td>
                            <td><span class="small text-muted"><?= htmlspecialchars($u['phone'] ?: 'N/A') ?></span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-secondary me-1" onclick='editUser(<?= json_encode($u) ?>)'>
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <?php if ($u['id'] !== current_user()['id']): ?>
                                    <a href="<?= BASE_URL ?>admin/users.php?delete_user=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete user <?= htmlspecialchars($u['name']) ?>?')">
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
                            <select name="role" id="userRoleSelect" class="form-select" required>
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
function resetUserForm() {
    document.getElementById('userModalTitle').innerText = 'Add New User';
    document.getElementById('editUserId').value = '';
    document.getElementById('userNameInput').value = '';
    document.getElementById('userEmailInput').value = '';
    document.getElementById('userRoleSelect').value = 'teacher';
    document.getElementById('userPhoneInput').value = '';
    document.getElementById('userDeptInput').value = 'Dept of CS & Mathematics';
    document.getElementById('userPassInput').value = '';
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

    const modal = new bootstrap.Modal(document.getElementById('userModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

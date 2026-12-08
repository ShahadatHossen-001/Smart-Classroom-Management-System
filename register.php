<?php
/**
 * User Registration / Sign-Up Portal
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    $user = current_user();
    header('Location: ' . get_dashboard_url($user['role']));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accountType = $_POST['account_type'] ?? 'student';
    $name = trim($_POST['name'] ?? '');
    $identifier = trim($_POST['identifier'] ?? '');
    $department = trim($_POST['department'] ?? 'Bioinformatics Engineering');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate email / student identifier
    $email = $identifier;
    if ($accountType === 'student') {
        // If student entered only numerical ID (e.g. 2409026), format as student email
        if (!str_contains($identifier, '@')) {
            $email = $identifier . '@bau.edu.bd';
        }
    }

    if (empty($name) || empty($identifier) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address or student ID.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match. Please re-enter.';
    } else {
        try {
            $pdo = getDBConnection();

            // Check if user already exists
            $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetch()) {
                $error = "An account with the identifier/email '{$email}' already exists. Please log in.";
            } else {
                $role = in_array($accountType, ['student', 'teacher', 'maintenance']) ? $accountType : 'student';
                $hash = password_hash($password, PASSWORD_BCRYPT);

                $stmtInsert = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, department, phone)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmtInsert->execute([$name, $email, $hash, $role, $department, $phone]);

                // Create a welcome notification
                $newUserId = $pdo->lastInsertId();
                create_notification($newUserId, "Welcome to SCSMS, {$name}! Your account has been registered.", 'general');

                $_SESSION['flash_success'] = "Account created successfully! You can now log in using '{$email}'.";
                header('Location: ' . BASE_URL . 'login.php');
                exit;
            }
        } catch (Exception $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - <?= APP_NAME ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #070b14 0%, #0f1c34 50%, #070b14 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }
        .register-card {
            background: #0f1c34;
            border: 1px solid #1e3152;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
            max-width: 540px;
            width: 100%;
            padding: 40px 35px;
            position: relative;
        }
        .bau-logo-container {
            width: 78px;
            height: 78px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 8px 24px rgba(37, 99, 235, 0.35);
            padding: 6px;
        }
        .bau-logo-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .role-switch-pill {
            display: flex;
            border: 1px solid #1e3152;
            border-radius: 12px;
            padding: 4px;
            background: #070b14;
            margin-bottom: 24px;
        }
        .role-switch-btn {
            flex: 1;
            text-align: center;
            padding: 9px 6px;
            border-radius: 8px;
            font-size: 0.86rem;
            font-weight: 600;
            cursor: pointer;
            color: #94a3b8;
            transition: all 0.2s ease;
        }
        .role-switch-btn.active {
            background: var(--primary-gradient);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
        }
        .form-control, .form-select {
            background: #070b14 !important;
            border-color: #1e3152 !important;
            color: #ffffff !important;
        }
        .form-control::placeholder {
            color: #64748b !important;
            opacity: 1;
        }
        .form-control:focus, .form-select:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2) !important;
        }
        .form-label {
            color: #cbd5e1 !important;
        }
        .input-group-text {
            background: #070b14 !important;
            border-color: #1e3152 !important;
            color: #38bdf8 !important;
        }
        .form-text {
            color: #94a3b8 !important;
        }
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            padding: 12px;
            font-weight: 700;
            border-radius: 12px;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.35);
        }
    </style>
</head>
<body>

<div class="register-card">
    <!-- Official BAU Logo -->
    <div class="bau-logo-container">
        <img src="<?= APP_LOGO ?>" alt="University Logo">
    </div>

    <h4 class="text-center fw-bold text-white mb-1">Create Account</h4>
    <p class="text-center small mb-3" style="color: #94a3b8 !important;">Join Smart Classroom &amp; Schedule Management System</p>

    <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php" id="registerForm">
        <!-- Account Role Switcher -->
        <input type="hidden" name="account_type" id="accountTypeInput" value="student">
        <div class="role-switch-pill">
            <div class="role-switch-btn active" id="tabStudent" onclick="selectRole('student')">
                <i class="fa-solid fa-user-graduate me-1"></i> Student
            </div>
            <div class="role-switch-btn" id="tabTeacher" onclick="selectRole('teacher')">
                <i class="fa-solid fa-chalkboard-user me-1"></i> Faculty Teacher
            </div>
            <div class="role-switch-btn" id="tabStaff" onclick="selectRole('maintenance')">
                <i class="fa-solid fa-screwdriver-wrench me-1"></i> Maintenance
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Shahadat Hossen" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary" id="labelIdentifier">Student ID or Student Gmail <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text border-end-0"><i class="fa-solid fa-id-card" id="identifierIcon"></i></span>
                <input type="text" name="identifier" id="inputIdentifier" class="form-control border-start-0 ps-0" placeholder="e.g. 2409026 or 2409026@bau.edu.bd" required value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>">
            </div>
            <div class="form-text small" id="identifierHint" style="color: #94a3b8 !important;">You can enter your Student ID or university email address.</div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-secondary">Department</label>
                <input type="text" name="department" class="form-control" value="Bioinformatics Engineering" placeholder="Department">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-secondary">Contact Phone</label>
                <input type="text" name="phone" class="form-control" placeholder="+880 17...">
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-secondary">Set Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Min. 6 chars" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-secondary">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3 py-2">
            <i class="fa-solid fa-user-plus me-2"></i>Complete Registration
        </button>
    </form>

    <div class="text-center pt-3 border-top" style="border-color: #1e3152 !important;">
        <p class="small mb-1 text-center" style="color: #94a3b8 !important;">Already registered?</p>
        <div class="text-center">
            <a href="<?= BASE_URL ?>login.php" class="text-info fw-bold text-decoration-none d-inline-flex align-items-center justify-content-center gap-1" style="font-size: 0.95rem;">
                <i class="fa-solid fa-right-to-bracket me-1"></i>Sign In Here <span style="font-size: 1.1rem; line-height: 1;">&rarr;</span>
            </a>
        </div>
    </div>

    <div class="text-center mt-3">
        <a href="<?= BASE_URL ?>" class="text-decoration-none small text-secondary" style="color: #94a3b8 !important;">
            <i class="fa-solid fa-arrow-left me-1"></i>Back to Homepage
        </a>
    </div>
</div>

<script src="<?= BASE_URL ?>assets/js/app.js"></script>
<script>
function selectRole(role) {
    document.getElementById('accountTypeInput').value = role;
    
    document.getElementById('tabStudent').classList.remove('active');
    document.getElementById('tabTeacher').classList.remove('active');
    document.getElementById('tabStaff').classList.remove('active');

    const labelId = document.getElementById('labelIdentifier');
    const inputId = document.getElementById('inputIdentifier');
    const hint = document.getElementById('identifierHint');
    const icon = document.getElementById('identifierIcon');

    if (role === 'student') {
        document.getElementById('tabStudent').classList.add('active');
        labelId.innerHTML = 'Student ID or Student Gmail <span class="text-danger">*</span>';
        inputId.placeholder = 'e.g. 2409026 or 2409026@bau.edu.bd';
        hint.innerText = 'You can enter your Student ID or student email address.';
        icon.className = 'fa-solid fa-id-card';
    } else if (role === 'teacher') {
        document.getElementById('tabTeacher').classList.add('active');
        labelId.innerHTML = 'Faculty Email Address <span class="text-danger">*</span>';
        inputId.placeholder = 'e.g. dr.name@bau.edu.bd';
        hint.innerText = 'Use your official departmental faculty email address.';
        icon.className = 'fa-solid fa-envelope';
    } else {
        document.getElementById('tabStaff').classList.add('active');
        labelId.innerHTML = 'Staff Email Address <span class="text-danger">*</span>';
        inputId.placeholder = 'e.g. maintenance@bau.edu.bd';
        hint.innerText = 'Use your official maintenance/workshop email address.';
        icon.className = 'fa-solid fa-envelope';
    }
}
</script>

</body>
</html>

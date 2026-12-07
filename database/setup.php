<?php
/**
 * One-Click Database Installer & Reset Tool
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/init_db.php';

$message = '';
$status = '';
$isProduction = (APP_ENV === 'production');
$configuredSetupToken = getenv('SETUP_TOKEN') ?: '';
$alreadyInitialized = false;

try {
    $checkPdo = connectOrCreateTargetDatabase();
    $alreadyInitialized = isDatabaseInitialized($checkPdo);
} catch (Exception $e) {
    // Connection may not be ready yet; handled on submit
}

if (isset($_POST['install']) || php_sapi_name() === 'cli') {
    try {
        if ($isProduction && php_sapi_name() !== 'cli') {
            $providedToken = trim((string)($_POST['setup_token'] ?? ''));
            if (empty($configuredSetupToken)) {
                throw new Exception("Database setup via web is disabled in production unless SETUP_TOKEN is configured in Render Environment Variables.");
            }
            if (!hash_equals($configuredSetupToken, $providedToken)) {
                throw new Exception("Invalid Setup Token. Please check your SETUP_TOKEN environment variable.");
            }
        }

        $pdoDb = connectOrCreateTargetDatabase();
        runDatabaseSchemaAndSeed($pdoDb);

        $status = 'success';
        $message = "Database '<strong>" . htmlspecialchars(DB_NAME) . "</strong>' and all required tables have been successfully initialized with real BAU data!";
    } catch (Exception $e) {
        $status = 'danger';
        $message = "Setup Error: " . htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .setup-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            max-width: 580px;
            width: 100%;
            padding: 35px;
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        .header-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: rgba(79, 70, 229, 0.1);
            color: #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            border-color: #2563eb;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 100%);
            border-color: #1d4ed8;
        }
        .bau-crest-mini {
            width: 72px;
            height: 72px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.2);
            padding: 4px;
        }
    </style>
</head>
<body>

<div class="setup-card">
    <div class="bau-crest-mini">
        <img src="<?= APP_LOGO ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: contain;">
    </div>
    <h3 class="text-center fw-bold text-dark mb-1">Database Setup</h3>
    <p class="text-center text-muted mb-4 fs-6">Smart Classroom &amp; Schedule Management System</p>

    <?php if ($message): ?>
        <div class="alert alert-<?= $status ?> d-flex align-items-center mb-4" role="alert">
            <i class="fa-solid <?= $status === 'success' ? 'fa-circle-check text-success' : 'fa-triangle-exclamation text-danger' ?> me-2 fs-5"></i>
            <div><?= $message ?></div>
        </div>
    <?php endif; ?>

    <div class="card bg-light border-0 p-3 mb-4">
        <h6 class="fw-semibold text-secondary mb-2"><i class="fa-solid fa-server me-2"></i>Target Configuration</h6>
        <div class="row g-2 small text-muted">
            <div class="col-6"><strong>Host:</strong> <?= htmlspecialchars(DB_HOST) ?>:<?= htmlspecialchars(DB_PORT) ?></div>
            <div class="col-6"><strong>Database:</strong> <?= htmlspecialchars(DB_NAME) ?></div>
            <div class="col-6"><strong>User:</strong> <?= htmlspecialchars(DB_USER) ?></div>
            <div class="col-6"><strong>SSL / Env:</strong> <?= DB_SSL ? 'TLS On' : 'Standard' ?> (<?= htmlspecialchars(APP_ENV) ?>)</div>
        </div>
    </div>

    <?php if ($status === 'success'): ?>
        <div class="d-grid gap-2">
            <a href="<?= BASE_URL ?>login.php" class="btn btn-primary py-2 fw-semibold">
                <i class="fa-solid fa-right-to-bracket me-2"></i>Go to Login Portal
            </a>
            <a href="<?= BASE_URL ?>" class="btn btn-outline-secondary py-2">
                <i class="fa-solid fa-house me-2"></i>Home Page
            </a>
        </div>
    <?php elseif ($isProduction && empty($configuredSetupToken)): ?>
        <div class="alert alert-info small mb-3">
            <i class="fa-solid fa-shield-halved me-1"></i>
            Web-based database reset is locked in production. Set <code>SETUP_TOKEN</code> in Render Environment Variables if you need to re-initialize via browser.
        </div>
        <div class="d-grid">
            <a href="<?= BASE_URL ?>" class="btn btn-outline-secondary py-2">
                <i class="fa-solid fa-house me-2"></i>Return Home
            </a>
        </div>
    <?php else: ?>
        <form method="POST">
            <?php if ($alreadyInitialized): ?>
                <div class="alert alert-warning small mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    Database already contains tables. Running initialization will reset tables to the default seed data.
                </div>
            <?php else: ?>
                <p class="small text-muted mb-3">Clicking the button below will create all 8 tables in <code><?= htmlspecialchars(DB_NAME) ?></code> and populate the BAU faculty, staff, and student accounts.</p>
            <?php endif; ?>

            <?php if ($isProduction): ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Setup Token</label>
                    <input type="password" name="setup_token" class="form-control" placeholder="Enter SETUP_TOKEN from Render env" required>
                </div>
            <?php endif; ?>

            <div class="d-grid">
                <button type="submit" name="install" class="btn btn-primary py-2 fw-semibold shadow-sm">
                    <i class="fa-solid fa-bolt me-2"></i>Run Database Initialization
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

</body>
</html>

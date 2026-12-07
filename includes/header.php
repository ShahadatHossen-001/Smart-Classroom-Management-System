<?php
/**
 * Shared Application Header & Top Navigation Bar
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentUser = current_user();
$unreadCount = $currentUser ? get_unread_notifications_count($currentUser['id']) : 0;
$recentNotifications = $currentUser ? get_user_notifications($currentUser['id'], 5) : [];
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= APP_SHORT_NAME ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom Style System -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <script>
        window.BASE_URL = '<?= BASE_URL ?>';
    </script>
</head>
<body>

<div class="app-wrapper">
    <!-- Sidebar Navigation -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Container -->
    <div class="app-main">
        <!-- Top Navbar: Midnight Gradient matching Hero Theme -->
        <header class="app-topbar" style="background: linear-gradient(180deg, #050914 0%, #091326 100%) !important; border-bottom: 1px solid rgba(56, 189, 248, 0.18) !important;">
            <div class="d-flex align-items-center gap-3">
                <button class="btn d-lg-none p-2 border" id="sidebarToggle" aria-label="Toggle Navigation" style="background: #0f172a; border-color: #1e293b; color: #ffffff;">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="page-title-area">
                    <h4 class="text-white mb-0" style="color: #ffffff !important; font-weight: 800; font-size: 1.25rem;"><?= htmlspecialchars($pageTitle) ?></h4>
                    <?php if ($pageSubtitle): ?>
                        <p class="mb-0" style="color: #94a3b8 !important; font-size: 0.82rem;"><?= htmlspecialchars($pageSubtitle) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="topbar-actions">
                <!-- Role Badge -->
                <span class="role-pill <?= htmlspecialchars($currentUser['role'] ?? '') ?>">
                    <i class="fa-solid fa-shield-halved me-1"></i><?= ucfirst(htmlspecialchars($currentUser['role'] ?? 'Guest')) ?>
                </span>

                <!-- Notification Dropdown -->
                <div class="dropdown">
                    <button class="notification-btn" data-bs-toggle="dropdown" aria-expanded="false" style="background: #0f172a; border: 1px solid #1e293b; color: #ffffff;">
                        <i class="fa-regular fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-badge"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border p-0" style="width: 320px; border-radius: 12px; overflow: hidden; background: #0f1c34; border-color: #1e3152;">
                        <li class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background: #070b14; border-color: #1e3152;">
                            <span class="fw-bold text-white fs-6">Notifications</span>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-primary rounded-pill"><?= $unreadCount ?> New</span>
                            <?php endif; ?>
                        </li>
                        <div style="max-height: 280px; overflow-y: auto;">
                            <?php if (empty($recentNotifications)): ?>
                                <li class="p-4 text-center text-muted small">
                                    <i class="fa-regular fa-bell-slash d-block fs-3 mb-2 opacity-50"></i>
                                    No notifications yet
                                </li>
                            <?php else: ?>
                                <?php foreach ($recentNotifications as $notif): ?>
                                    <li class="border-bottom" style="border-color: #1e3152 !important;">
                                        <a href="<?= !empty($notif['link']) ? BASE_URL . htmlspecialchars($notif['link']) : '#' ?>" class="dropdown-item p-3 text-wrap small notification-item <?= $notif['is_read'] ? 'text-secondary' : 'fw-medium' ?>" data-id="<?= $notif['id'] ?>" style="color: #cbd5e1;">
                                            <div class="d-flex align-items-start gap-2">
                                                <i class="fa-solid fa-circle-info text-info mt-1"></i>
                                                <div>
                                                    <p class="mb-1 text-white"><?= htmlspecialchars($notif['message']) ?></p>
                                                    <span class="text-muted" style="font-size: 0.72rem;"><?= date('M d, g:i A', strtotime($notif['created_at'])) ?></span>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <li class="p-2 text-center" style="background: #070b14;">
                            <a href="<?= BASE_URL ?>notifications.php" class="text-decoration-none small text-info fw-semibold">View All Notifications &rarr;</a>
                        </li>
                    </ul>
                </div>

                <!-- User Profile Dropdown -->
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle gap-2 text-white" data-bs-toggle="dropdown">
                        <div class="avatar-badge" style="background: #1e3a8a; color: #93c5fd; border: 2px solid rgba(147, 197, 253, 0.4);">
                            <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="d-none d-md-block text-start" style="line-height: 1.2;">
                            <span class="fw-semibold text-white d-block small"><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></span>
                            <span class="text-muted small" style="font-size: 0.75rem; color: #94a3b8 !important;"><?= htmlspecialchars($currentUser['email'] ?? '') ?></span>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2" style="background: #0f1c34; border-color: #1e3152;">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php" style="color: #cbd5e1;"><i class="fa-regular fa-user me-2 text-info"></i>My Profile</a></li>
                        <li><hr class="dropdown-divider" style="border-color: #1e3152;"></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Sign Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Content Body Wrapper -->
        <main class="content-body">
            <!-- Flash Message Alerts -->
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4 d-flex align-items-center" role="alert">
                    <i class="fa-solid fa-circle-check fs-5 me-2"></i>
                    <div><?= $_SESSION['flash_success'] ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4 d-flex align-items-center" role="alert">
                    <i class="fa-solid fa-triangle-exclamation fs-5 me-2"></i>
                    <div><?= $_SESSION['flash_error'] ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

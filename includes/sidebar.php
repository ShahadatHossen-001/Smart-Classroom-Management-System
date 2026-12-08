<?php
/**
 * Dynamic Sidebar Navigation tailored to Active Role
 * Smart Classroom and Schedule Management System (SCSMS)
 */

$user = current_user();
$role = $user['role'] ?? 'student';
$isCR = is_cr_student($user);
$currentScript = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<aside class="app-sidebar">
    <!-- Brand Info (Clicking returns to Home Page) -->
    <a href="<?= BASE_URL ?>" class="sidebar-brand text-decoration-none" title="Return to SCSMS Homepage">
        <div class="sidebar-logo-badge me-2">
            <img src="<?= APP_LOGO ?>" alt="BAU Logo">
        </div>
        <div>
            <div class="brand-name">SCSMS</div>
            <div class="brand-sub"><i class="fa-solid fa-house me-1" style="font-size: 0.65rem;"></i>Home Page</div>
        </div>
    </a>

    <!-- Navigation Links based on role -->
    <div class="sidebar-menu">
        <?php if ($role === 'admin'): ?>
            <div class="menu-label">Main Administration</div>
            <a href="<?= BASE_URL ?>admin/index.php" class="sidebar-link <?= ($currentDir === 'admin' && $currentScript === 'index.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Admin Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>admin/classrooms.php" class="sidebar-link <?= ($currentScript === 'classrooms.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-door-open"></i>
                <span>Classroom Database</span>
            </a>
            <a href="<?= BASE_URL ?>admin/schedules.php" class="sidebar-link <?= ($currentScript === 'schedules.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Class Schedules</span>
            </a>
            <a href="<?= BASE_URL ?>admin/bookings.php" class="sidebar-link <?= ($currentScript === 'bookings.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-handshake"></i>
                <span>Room Bookings</span>
            </a>
            <a href="<?= BASE_URL ?>admin/problems.php" class="sidebar-link <?= ($currentScript === 'problems.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Maintenance Issues</span>
            </a>

            <div class="menu-label mt-3">Academic Setup</div>
            <a href="<?= BASE_URL ?>admin/courses.php" class="sidebar-link <?= ($currentScript === 'courses.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-book-bookmark"></i>
                <span>Courses & Sections</span>
            </a>
            <a href="<?= BASE_URL ?>admin/users.php" class="sidebar-link <?= ($currentScript === 'users.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-users-gear"></i>
                <span>Manage Users</span>
            </a>

        <?php elseif ($role === 'teacher'): ?>
            <div class="menu-label">Teacher Portal</div>
            <a href="<?= BASE_URL ?>teacher/index.php" class="sidebar-link <?= ($currentDir === 'teacher' && $currentScript === 'index.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>My Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>teacher/schedule.php" class="sidebar-link <?= ($currentScript === 'schedule.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-week"></i>
                <span>Personal Timetable</span>
            </a>
            <a href="<?= BASE_URL ?>teacher/recommend.php" class="sidebar-link <?= ($currentScript === 'recommend.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>Room Recommender</span>
            </a>
            <a href="<?= BASE_URL ?>teacher/availability.php" class="sidebar-link <?= ($currentScript === 'availability.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-magnifying-glass-chart"></i>
                <span>Check Availability</span>
            </a>

            <div class="menu-label mt-3">Maintenance Support</div>
            <a href="<?= BASE_URL ?>teacher/report_problem.php" class="sidebar-link <?= ($currentScript === 'report_problem.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-bullhorn"></i>
                <span>Report Classroom Issue</span>
            </a>
            <a href="<?= BASE_URL ?>teacher/my_problems.php" class="sidebar-link <?= ($currentScript === 'my_problems.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-list-check"></i>
                <span>My Reported Issues</span>
            </a>

        <?php elseif ($role === 'student'): ?>
            <div class="menu-label">Student Portal</div>
            <a href="<?= BASE_URL ?>student/index.php" class="sidebar-link <?= ($currentDir === 'student' && $currentScript === 'index.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Student Hub</span>
            </a>
            <a href="<?= BASE_URL ?>student/schedule.php" class="sidebar-link <?= ($currentScript === 'schedule.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Weekly Routine</span>
            </a>

            <?php if ($isCR): ?>
                <div class="menu-label mt-3">CR Classroom Access</div>
                <a href="<?= BASE_URL ?>student/index.php#book-classroom" class="sidebar-link">
                    <i class="fa-solid fa-calendar-plus"></i>
                    <span>Book a Classroom</span>
                </a>
                <a href="<?= BASE_URL ?>student/availability.php" class="sidebar-link <?= ($currentScript === 'availability.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-door-open"></i>
                    <span>Available Classrooms</span>
                </a>
                <a href="<?= BASE_URL ?>student/index.php#my-booking-requests" class="sidebar-link">
                    <i class="fa-solid fa-hourglass-half"></i>
                    <span>My Booking Requests</span>
                </a>
                <a href="<?= BASE_URL ?>student/index.php#booking-history" class="sidebar-link">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Booking History</span>
                </a>
            <?php endif; ?>

            <div class="menu-label mt-3">Helpdesk</div>
            <a href="<?= BASE_URL ?>student/report_problem.php" class="sidebar-link <?= ($currentScript === 'report_problem.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-bullhorn"></i>
                <span>Report Classroom Issue</span>
            </a>
            <a href="<?= BASE_URL ?>student/complaints.php" class="sidebar-link <?= ($currentScript === 'complaints.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-bars-progress"></i>
                <span>Track Complaint Status</span>
            </a>

        <?php elseif ($role === 'maintenance'): ?>
            <div class="menu-label">Technician Portal</div>
            <a href="<?= BASE_URL ?>maintenance/index.php" class="sidebar-link <?= ($currentDir === 'maintenance' && $currentScript === 'index.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-screwdriver-wrench"></i>
                <span>Assigned Work Queue</span>
            </a>
        <?php endif; ?>

        <div class="menu-label mt-3">General</div>
        <a href="<?= BASE_URL ?>notifications.php" class="sidebar-link <?= ($currentScript === 'notifications.php') ? 'active' : '' ?>">
            <i class="fa-regular fa-bell"></i>
            <span>Notifications</span>
        </a>
        <a href="<?= BASE_URL ?>profile.php" class="sidebar-link <?= ($currentScript === 'profile.php') ? 'active' : '' ?>">
            <i class="fa-regular fa-user"></i>
            <span>My Account</span>
        </a>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="user-mini-card">
            <div class="avatar-badge">
                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div class="text-white text-truncate fw-semibold small">
                    <?= htmlspecialchars($user['name'] ?? 'User') ?>
                    <?php if ($isCR): ?>
                        <span class="badge bg-info text-dark ms-1" style="font-size: 0.62rem;">CR</span>
                    <?php endif; ?>
                </div>
                <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= htmlspecialchars($user['department'] ?? 'BAU') ?></div>
            </div>
            <a href="<?= BASE_URL ?>logout.php" class="text-muted hover-text-white p-1" title="Sign Out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

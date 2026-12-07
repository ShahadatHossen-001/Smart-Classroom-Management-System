<?php
/**
 * Main Landing Page
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to user dashboard
if (is_logged_in()) {
    $user = current_user();
    header('Location: ' . get_dashboard_url($user['role']));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - BAU</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body {
            background-color: var(--bg-main);
            color: var(--text-primary);
            overflow-x: hidden;
        }
        /* Unified Sleek Navbar seamlessly matching Hero Section */
        .site-navbar {
            background: linear-gradient(180deg, #050914 0%, #091326 100%) !important;
            border-bottom: 1px solid rgba(56, 189, 248, 0.18) !important;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.6);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1030;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .nav-crest-badge {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #ffffff;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
            border: 2px solid rgba(56, 189, 248, 0.5);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            flex-shrink: 0;
        }
        .nav-crest-badge:hover {
            transform: scale(1.06);
            box-shadow: 0 6px 18px rgba(56, 189, 248, 0.6);
        }
        .nav-crest-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .btn-nav-outline {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff !important;
            padding: 7px 18px;
            font-weight: 600;
            font-size: 0.88rem;
            border-radius: 10px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            backdrop-filter: blur(8px);
        }
        .btn-nav-outline:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: #38bdf8;
            color: #38bdf8 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(56, 189, 248, 0.3);
        }
        .btn-nav-primary {
            background: var(--primary-gradient);
            border: none;
            color: #ffffff !important;
            padding: 7px 20px;
            font-weight: 700;
            font-size: 0.88rem;
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.45);
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn-nav-primary:hover {
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.65);
            transform: translateY(-1px);
            color: #ffffff !important;
        }
        /* Hero Section matching Header */
        .hero-section {
            background-color: #070c18 !important;
            background: radial-gradient(circle at 50% 10%, #0e2247 0%, #060a14 70%, #020408 100%) !important;
            padding: 85px 0 80px;
            border-bottom: 1px solid rgba(56, 189, 248, 0.15);
        }
        .hero-section * {
            color: #ffffff;
        }
        .gradient-text {
            background: linear-gradient(135deg, #60a5fa 0%, #38bdf8 50%, #93c5fd 100%);
            -webkit-background-clip: text;
            -webkit-fill-color: transparent;
            -webkit-text-fill-color: transparent;
            color: #60a5fa !important;
        }
        .bau-crest-badge {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #ffffff;
            padding: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.4);
            border: 3px solid rgba(59, 130, 246, 0.5);
        }
        .bau-crest-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .feature-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 30px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            box-shadow: var(--shadow-card);
        }
        .feature-card:hover {
            transform: translateY(-6px);
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 18px 36px rgba(37, 99, 235, 0.2);
        }
        .feature-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #ffffff;
            margin-bottom: 20px;
            box-shadow: 0 8px 16px rgba(37, 99, 235, 0.35);
        }
        .btn-custom-primary {
            background: var(--primary-gradient);
            color: #ffffff !important;
            padding: 12px 30px;
            font-weight: 700;
            border-radius: 12px;
            border: none;
            box-shadow: 0 8px 22px rgba(37, 99, 235, 0.4);
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-custom-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.5);
            color: #ffffff !important;
        }
        .btn-custom-outline {
            border: 1px solid rgba(255, 255, 255, 0.4);
            color: #ffffff !important;
            padding: 12px 26px;
            font-weight: 600;
            border-radius: 12px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
            background: rgba(255, 255, 255, 0.08);
        }
        .btn-custom-outline:hover {
            border-color: #60a5fa;
            color: #ffffff !important;
            background: rgba(59, 130, 246, 0.25);
            transform: translateY(-2px);
        }
        .faculty-tagline {
            color: #2563eb;
            font-weight: 700;
            font-size: 1.08rem;
            letter-spacing: 0.02em;
        }
        [data-theme="dark"] .faculty-tagline, [data-bs-theme="dark"] .faculty-tagline {
            color: #60a5fa !important;
            text-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
        }
        .team-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            padding: 16px;
            border-radius: 12px;
            transition: all 0.2s ease;
            text-align: center;
        }
        .team-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.2);
        }
    </style>
</head>
<body>

<!-- Navbar: Seamlessly Matched with Hero Section -->
<nav class="navbar navbar-expand-lg site-navbar">
    <div class="container">
        <!-- Brand with BAU Official Crest Logo -->
        <a class="navbar-brand fw-bold d-flex align-items-center gap-3 text-decoration-none" href="<?= BASE_URL ?>">
            <div class="nav-crest-badge">
                <img src="<?= APP_LOGO ?>" alt="BAU Crest">
            </div>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-5 fw-extrabold text-white" style="line-height: 1.1; letter-spacing: -0.02em;">SCSMS</span>
                    <span class="badge rounded-pill fw-bold" style="background: rgba(37, 99, 235, 0.35); border: 1px solid rgba(56, 189, 248, 0.45); color: #38bdf8; font-size: 0.65rem; letter-spacing: 0.08em; padding: 2px 7px;">BAU CAMPUS</span>
                </div>
                <span class="text-muted d-block small" style="font-size: 0.72rem; color: #94a3b8 !important; letter-spacing: 0.02em;">Bangladesh Agricultural University</span>
            </div>
        </a>

        <!-- Right Side Nav Actions -->
        <div class="d-flex align-items-center gap-2">
            <a href="<?= BASE_URL ?>login.php" class="btn-nav-outline">
                <i class="fa-solid fa-right-to-bracket me-1 text-info"></i>Sign In
            </a>
            <a href="<?= BASE_URL ?>register.php" class="btn-nav-primary">
                <i class="fa-solid fa-user-plus me-1"></i>Register
            </a>
        </div>
    </div>
</nav>

<!-- Hero Section: Pure Black Background & All White/Ice-Blue Text -->
<section class="hero-section text-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <!-- BAU Logo Crest -->
                <div class="bau-crest-badge">
                    <img src="<?= APP_LOGO ?>" alt="University Logo">
                </div>

                <div class="mb-2">
                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: rgba(37, 99, 235, 0.35); border: 1px solid #3b82f6; color: #93c5fd !important; font-size: 0.85rem;">
                        <i class="fa-solid fa-building-columns me-1"></i> Bangladesh Agricultural University
                    </span>
                </div>

                <h1 class="display-4 fw-extrabold mb-3 text-white">
                    Smart Classroom &amp; <br><span class="gradient-text">Schedule Management System</span>
                </h1>
                <p class="lead mb-4 px-lg-5 text-white" style="color: #ffffff !important; opacity: 0.95; font-size: 1.12rem; font-weight: 400; line-height: 1.6;">
                    Centralizing university classroom scheduling, automated double-booking conflict detection, real-time availability checks, intelligent room recommendations, and maintenance problem tracking.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= BASE_URL ?>login.php" class="btn-custom-primary">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In to Portal
                    </a>
                    <a href="<?= BASE_URL ?>register.php" class="btn-custom-outline">
                        <i class="fa-solid fa-user-plus me-2"></i>Create Account
                    </a>
                    <a href="<?= BASE_URL ?>database/setup.php" class="btn py-2 px-3 rounded-3" style="border: 1px dashed rgba(255,255,255,0.35); color: #cbd5e1 !important; background: rgba(255,255,255,0.05);">
                        <i class="fa-solid fa-database me-1"></i>DB Setup
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modules / Features -->
<section class="py-5" style="background: var(--bg-main);">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-extrabold text-dark">Intelligent Campus Automation</h2>
            <p class="text-muted">Ten interconnected modules sharing a real-time relational database.</p>
        </div>
        <div class="row g-4">
            <!-- Feature 1 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <h5 class="fw-bold mb-2 text-dark">Automated Conflict Detection</h5>
                    <p class="text-muted small mb-0">Eliminates double bookings by comparing start/end times across classrooms, instructors, and student batches before scheduling.</p>
                </div>
            </div>
            <!-- Feature 2 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                    <h5 class="fw-bold mb-2 text-dark">Room Recommendation Engine</h5>
                    <p class="text-muted small mb-0">Suggests the best-fitting available room based on required capacity, time slot, and equipment (projectors, AC, computers) with zero seat wastage.</p>
                </div>
            </div>
            <!-- Feature 3 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                    <h5 class="fw-bold mb-2 text-dark">Problem Tracking Pipeline</h5>
                    <p class="text-muted small mb-0">Transparent multi-stage resolution pipeline (Reported &rarr; Assigned &rarr; In Progress &rarr; Resolved) with live notifications for students &amp; staff.</p>
                </div>
            </div>
            <!-- Feature 4 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa-solid fa-calendar-check"></i></div>
                    <h5 class="fw-bold mb-2 text-dark">Classroom Availability Checker</h5>
                    <p class="text-muted small mb-0">Computes real-time availability on demand dynamically by cross-referencing regular schedules and one-off bookings.</p>
                </div>
            </div>
            <!-- Feature 5 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa-solid fa-users-rectangle"></i></div>
                    <h5 class="fw-bold mb-2 text-dark">4 Role-Specific Dashboards</h5>
                    <p class="text-muted small mb-0">Tailored, simplified interfaces for Administrators, Faculty Teachers, Students, and Maintenance Technicians.</p>
                </div>
            </div>
            <!-- Feature 6 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa-solid fa-bell"></i></div>
                    <h5 class="fw-bold mb-2 text-dark">In-App Notification Alerts</h5>
                    <p class="text-muted small mb-0">Instant system updates for booking approvals, routine changes, and equipment repair updates.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Team & Project Credits -->
<section class="py-5 border-top" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
    <div class="container text-center py-3">
        <img src="<?= APP_LOGO ?>" alt="Logo" style="width: 52px; height: 52px; object-fit: contain; margin-bottom: 12px;">
        <h4 class="fw-extrabold mb-1 text-dark">Bangladesh Agricultural University</h4>
        <!-- High Contrast Faculty Tagline -->
        <p class="faculty-tagline mb-4">Faculty of Agricultural Engineering and Technology &bull; Dept. of Computer Science &amp; Mathematics</p>
        
        <div class="row justify-content-center g-3 text-center">
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <i class="fa-solid fa-user-graduate text-primary me-2"></i><strong class="text-dark">Shahadat Hossen</strong>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <i class="fa-solid fa-user-graduate text-primary me-2"></i><strong class="text-dark">MD. Foysal Mahmud</strong>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <i class="fa-solid fa-user-graduate text-primary me-2"></i><strong class="text-dark">Md. Sowaib Abdullah</strong>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <i class="fa-solid fa-user-graduate text-primary me-2"></i><strong class="text-dark">Marzia Binte Aziz</strong>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="<?= BASE_URL ?>assets/js/app.js"></script>

</body>
</html>

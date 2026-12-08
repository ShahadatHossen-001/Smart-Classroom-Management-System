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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        html {
            scroll-behavior: smooth;
        }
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
            padding: 13px 0;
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
        .nav-center-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .nav-center-link {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            transition: color 0.2s ease;
        }
        .nav-center-link:hover {
            color: #38bdf8;
        }
        .btn-nav-outline {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff !important;
            padding: 8px 18px;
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
            background: rgba(255, 255, 255, 0.14);
            border-color: #38bdf8;
            color: #38bdf8 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(56, 189, 248, 0.3);
        }
        .btn-nav-primary {
            background: var(--primary-gradient);
            border: none;
            color: #ffffff !important;
            padding: 8px 20px;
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
            position: relative;
            background-color: #070c18 !important;
            background-image:
                linear-gradient(rgba(56, 189, 248, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56, 189, 248, 0.04) 1px, transparent 1px),
                radial-gradient(circle at 50% 8%, #0e2247 0%, #060a14 68%, #020408 100%) !important;
            background-size: 44px 44px, 44px 44px, 100% 100% !important;
            padding: 76px 0 64px;
            border-bottom: 1px solid rgba(56, 189, 248, 0.18);
        }
        .hero-section * {
            color: #ffffff;
        }
        .hero-title {
            letter-spacing: -0.03em;
            line-height: 1.12;
        }
        .gradient-text {
            background: linear-gradient(135deg, #60a5fa 0%, #38bdf8 50%, #93c5fd 100%);
            -webkit-background-clip: text;
            -webkit-fill-color: transparent;
            -webkit-text-fill-color: transparent;
            color: #60a5fa !important;
        }
        .bau-crest-badge {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: #ffffff;
            padding: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            box-shadow: 0 12px 32px rgba(37, 99, 235, 0.42);
            border: 3px solid rgba(59, 130, 246, 0.55);
        }
        .bau-crest-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .hero-subtitle {
            color: #e2e8f0 !important;
            font-size: 1.08rem;
            font-weight: 400;
            line-height: 1.7;
            max-width: 720px;
            margin-left: auto;
            margin-right: auto;
        }
        .hero-metrics-bar {
            margin-top: 48px;
            background: rgba(15, 28, 52, 0.65);
            border: 1px solid rgba(56, 189, 248, 0.22);
            border-radius: 16px;
            backdrop-filter: blur(10px);
            padding: 18px 20px;
        }
        .hero-metric-item {
            padding: 6px 12px;
        }
        .hero-metric-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: #38bdf8 !important;
            letter-spacing: -0.02em;
        }
        .hero-metric-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #cbd5e1 !important;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Section Eyebrow */
        .section-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 999px;
            background: var(--primary-light);
            color: var(--primary);
            border: 1px solid rgba(37, 99, 235, 0.2);
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .section-title {
            letter-spacing: -0.025em;
            font-weight: 800;
            color: var(--text-primary);
        }

        /* Feature Cards */
        .feature-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 28px;
            transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            box-shadow: var(--shadow-card);
            position: relative;
            overflow: hidden;
        }
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.28s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: rgba(37, 99, 235, 0.4);
            box-shadow: 0 18px 36px rgba(37, 99, 235, 0.14);
        }
        .feature-card:hover::before {
            opacity: 1;
        }
        .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: 13px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            color: #ffffff;
            box-shadow: 0 8px 16px rgba(37, 99, 235, 0.28);
        }
        .feature-tag {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--primary);
            background: var(--primary-light);
            padding: 4px 10px;
            border-radius: 999px;
            letter-spacing: 0.02em;
        }

        /* Role Portals Strip */
        .portal-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px 22px;
            height: 100%;
            transition: all 0.25s ease;
            box-shadow: var(--shadow-subtle);
            display: flex;
            flex-direction: column;
        }
        .portal-card:hover {
            border-color: rgba(37, 99, 235, 0.45);
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .portal-icon-ring {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: var(--primary-light);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            margin-bottom: 14px;
        }

        /* CTA Buttons */
        .btn-custom-primary {
            background: var(--primary-gradient);
            color: #ffffff !important;
            padding: 13px 30px;
            font-weight: 700;
            font-size: 0.96rem;
            border-radius: 12px;
            border: none;
            box-shadow: 0 8px 22px rgba(37, 99, 235, 0.42);
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn-custom-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.55);
            color: #ffffff !important;
        }
        .btn-custom-outline {
            border: 1px solid rgba(255, 255, 255, 0.35);
            color: #ffffff !important;
            padding: 13px 28px;
            font-weight: 600;
            font-size: 0.96rem;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.2s ease;
            background: rgba(255, 255, 255, 0.08);
        }
        .btn-custom-outline:hover {
            border-color: #60a5fa;
            color: #ffffff !important;
            background: rgba(59, 130, 246, 0.22);
            transform: translateY(-2px);
        }

        /* Credits & Footer */
        .faculty-tagline {
            color: #2563eb;
            font-weight: 700;
            font-size: 1.04rem;
            letter-spacing: 0.015em;
        }
        .team-card {
            background: var(--bg-main);
            border: 1px solid var(--border-color);
            padding: 18px 16px;
            border-radius: 14px;
            transition: all 0.22s ease;
            text-align: center;
            height: 100%;
        }
        .team-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.14);
            background: var(--bg-surface);
        }
        .team-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        .site-footer {
            background: linear-gradient(180deg, #091326 0%, #050914 100%);
            border-top: 1px solid rgba(56, 189, 248, 0.18);
            color: #cbd5e1;
            padding: 28px 0;
        }
        .site-footer a {
            color: #93c5fd;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.86rem;
            transition: color 0.2s ease;
        }
        .site-footer a:hover {
            color: #38bdf8;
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

        <!-- Center Section Links -->
        <div class="nav-center-links d-none d-lg-flex">
            <a href="#features" class="nav-center-link">Capabilities</a>
            <a href="#portals" class="nav-center-link">User Portals</a>
            <a href="#credits" class="nav-center-link">Department &amp; Team</a>
        </div>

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

<!-- Hero Section: Black/Midnight Navy Background & White/Ice-Blue Text -->
<section class="hero-section text-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <!-- BAU Logo Crest -->
                <div class="bau-crest-badge">
                    <img src="<?= APP_LOGO ?>" alt="University Logo">
                </div>

                <div class="mb-3">
                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: rgba(37, 99, 235, 0.35); border: 1px solid #3b82f6; color: #93c5fd !important; font-size: 0.82rem; letter-spacing: 0.03em;">
                        <i class="fa-solid fa-building-columns me-1"></i> Bangladesh Agricultural University
                    </span>
                </div>

                <h1 class="display-4 fw-extrabold mb-3 text-white hero-title">
                    Smart Classroom &amp; <br><span class="gradient-text">Schedule Management System</span>
                </h1>
                <p class="hero-subtitle mb-4">
                    A unified academic operations platform for university classroom scheduling, automated conflict prevention, live room availability checks, intelligent space recommendations, and maintenance tracking.
                </p>

                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= BASE_URL ?>login.php" class="btn-custom-primary">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In to Portal
                    </a>
                    <a href="<?= BASE_URL ?>register.php" class="btn-custom-outline">
                        <i class="fa-solid fa-user-plus me-2"></i>Create Account
                    </a>
                </div>

                <!-- Key System Highlights Strip -->
                <div class="hero-metrics-bar">
                    <div class="row g-3 text-center align-items-center">
                        <div class="col-6 col-md-3">
                            <div class="hero-metric-item">
                                <div class="hero-metric-value">4 Portals</div>
                                <div class="hero-metric-label">Role-Based Access</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="hero-metric-item">
                                <div class="hero-metric-value">Zero Overlap</div>
                                <div class="hero-metric-label">Conflict Detection</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="hero-metric-item">
                                <div class="hero-metric-value">Smart Match</div>
                                <div class="hero-metric-label">Room Recommender</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="hero-metric-item">
                                <div class="hero-metric-value">4-Stage</div>
                                <div class="hero-metric-label">Maintenance Flow</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modules / Features -->
<section id="features" class="py-5" style="background: var(--bg-main);">
    <div class="container py-4">
        <div class="text-center mb-5">
            <div class="section-eyebrow">
                <i class="fa-solid fa-microchip"></i> Core Capabilities
            </div>
            <h2 class="section-title mb-2">Intelligent Campus Automation</h2>
            <p class="text-muted mx-auto" style="max-width: 600px;">Purpose-built modules working on a centralized relational database to keep classes, rooms, and facilities running smoothly.</p>
        </div>

        <div class="row g-4">
            <!-- Feature 1 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                        <span class="feature-tag">Conflict Engine</span>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-primary);">Automated Conflict Detection</h5>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">Eliminates double bookings by comparing start and end times across classrooms, instructors, and student batches before any schedule is saved.</p>
                </div>
            </div>
            <!-- Feature 2 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="feature-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                        <span class="feature-tag">Smart Match</span>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-primary);">Room Recommendation Engine</h5>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">Ranks best-fitting available classrooms by required seating capacity, time slot, and equipment (projectors, AC, computers) to minimize seat wastage.</p>
                </div>
            </div>
            <!-- Feature 3 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="feature-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                        <span class="feature-tag">Issue Pipeline</span>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-primary);">Problem Tracking Pipeline</h5>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">Transparent multi-stage repair workflow (Reported &rarr; Assigned &rarr; In Progress &rarr; Resolved) with technician notes and live status tracking.</p>
                </div>
            </div>
            <!-- Feature 4 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="feature-icon"><i class="fa-solid fa-calendar-check"></i></div>
                        <span class="feature-tag">Live Status</span>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-primary);">Classroom Availability Checker</h5>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">Computes real-time room availability on demand by cross-referencing regular academic timetables, approved bookings, and maintenance status.</p>
                </div>
            </div>
            <!-- Feature 5 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="feature-icon"><i class="fa-solid fa-users-rectangle"></i></div>
                        <span class="feature-tag">Role Access</span>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-primary);">4 Role-Specific Dashboards</h5>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">Dedicated portals for Administrators, Faculty Teachers, Students (login with Student ID or email), and University Maintenance Engineers.</p>
                </div>
            </div>
            <!-- Feature 6 -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="feature-icon"><i class="fa-solid fa-bell"></i></div>
                        <span class="feature-tag">Instant Alerts</span>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-primary);">In-App Notification Center</h5>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">Automatic alerts for classroom booking approvals or rejections, schedule changes, assigned maintenance tickets, and resolution updates.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Role Portals Overview -->
<section id="portals" class="py-5 border-top" style="background: var(--bg-surface); border-color: var(--border-color) !important;">
    <div class="container py-3">
        <div class="text-center mb-5">
            <div class="section-eyebrow">
                <i class="fa-solid fa-layer-group"></i> Dedicated Portals
            </div>
            <h2 class="section-title mb-2">Built for Every Campus Role</h2>
            <p class="text-muted mx-auto" style="max-width: 560px;">Sign in directly with your institutional email or Student ID to access your tailored workspace.</p>
        </div>

        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="portal-card">
                    <div class="portal-icon-ring"><i class="fa-solid fa-user-graduate"></i></div>
                    <h6 class="fw-bold mb-2" style="color: var(--text-primary);">Students</h6>
                    <p class="text-muted small mb-3 flex-grow-1">View class routines, search free study rooms, and submit or track classroom equipment issues.</p>
                    <a href="<?= BASE_URL ?>login.php" class="small fw-bold text-decoration-none text-primary">Student Login <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="portal-card">
                    <div class="portal-icon-ring"><i class="fa-solid fa-chalkboard-user"></i></div>
                    <h6 class="fw-bold mb-2" style="color: var(--text-primary);">Faculty Teachers</h6>
                    <p class="text-muted small mb-3 flex-grow-1">Check teaching schedules, run the smart room recommender, and request conflict-free extra classes.</p>
                    <a href="<?= BASE_URL ?>login.php" class="small fw-bold text-decoration-none text-primary">Teacher Login <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="portal-card">
                    <div class="portal-icon-ring"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                    <h6 class="fw-bold mb-2" style="color: var(--text-primary);">Maintenance Staff</h6>
                    <p class="text-muted small mb-3 flex-grow-1">Manage assigned repair queues, update progress stages, and record technician resolution notes.</p>
                    <a href="<?= BASE_URL ?>login.php" class="small fw-bold text-decoration-none text-primary">Staff Login <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="portal-card">
                    <div class="portal-icon-ring"><i class="fa-solid fa-shield-halved"></i></div>
                    <h6 class="fw-bold mb-2" style="color: var(--text-primary);">Administrators</h6>
                    <p class="text-muted small mb-3 flex-grow-1">Manage classrooms, courses, conflict-checked routines, booking approvals, and technician assignments.</p>
                    <a href="<?= BASE_URL ?>login.php" class="small fw-bold text-decoration-none text-primary">Admin Login <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Team & Project Credits -->
<section id="credits" class="py-5 border-top" style="background: var(--bg-main); border-color: var(--border-color) !important;">
    <div class="container text-center py-3">
        <img src="<?= APP_LOGO ?>" alt="Logo" style="width: 56px; height: 56px; object-fit: contain; margin-bottom: 12px;">
        <h4 class="fw-extrabold mb-1" style="color: var(--text-primary);">Bangladesh Agricultural University</h4>
        <!-- High Contrast Faculty Tagline -->
        <p class="faculty-tagline mb-4">Faculty of Agricultural Engineering and Technology &bull; Dept. of Computer Science &amp; Mathematics</p>

        <div class="row justify-content-center g-3 text-center">
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <div class="team-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                    <div class="fw-bold" style="color: var(--text-primary);">Shahadat Hossen</div>
                    <div class="text-muted small">Developer</div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <div class="team-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                    <div class="fw-bold" style="color: var(--text-primary);">MD. Foysal Mahmud</div>
                    <div class="text-muted small">Developer</div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <div class="team-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                    <div class="fw-bold" style="color: var(--text-primary);">Md. Sowaib Abdullah</div>
                    <div class="text-muted small">Developer</div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="team-card">
                    <div class="team-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                    <div class="fw-bold" style="color: var(--text-primary);">Marzia Binte Aziz</div>
                    <div class="text-muted small">Developer</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Sleek Institutional Footer matching Navbar -->
<footer class="site-footer">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2 small">
                <span class="fw-bold text-white">SCSMS</span>
                <span class="text-secondary">&bull;</span>
                <span>Dept. of Computer Science &amp; Mathematics, BAU</span>
            </div>
            <div class="d-flex align-items-center gap-4">
                <a href="<?= BASE_URL ?>login.php">Sign In</a>
                <a href="<?= BASE_URL ?>register.php">Register</a>
                <?php if (APP_ENV !== 'production'): ?>
                    <a href="<?= BASE_URL ?>database/setup.php">DB Setup</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>assets/js/app.js"></script>

</body>
</html>

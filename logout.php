<?php
/**
 * User Logout
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

logout_user();

session_start();
$_SESSION['flash_success'] = 'You have been successfully logged out.';
header('Location: ' . BASE_URL . 'login.php');
exit;

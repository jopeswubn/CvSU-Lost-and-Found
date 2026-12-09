<?php
// auth/logout.php - destroy the session and go back to the login page

require_once __DIR__ . '/../includes/auth_check.php';

if (is_logged_in()) {
    log_action($conn, (int)$_SESSION['user_id'], 'logout', 'User logged out.');
}

$_SESSION = [];
session_destroy();

// Start a fresh session just to show the "logged out" message
session_start();
session_regenerate_id(true);
set_flash('success', 'You have been logged out.');
redirect('auth/login.php');

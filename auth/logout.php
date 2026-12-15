<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) log_action($conn, $_SESSION['user_id'], 'logout');
$_SESSION = [];
session_destroy();
session_start();
flash('You have been logged out.');
redirect('auth/login.php');

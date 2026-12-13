<?php
// Include at the top of any protected page.
// For admin-only pages set $requireAdmin = true; BEFORE including this file.
require_once __DIR__ . '/functions.php';
if (!is_logged_in()) { flash('Please log in first.', 'error'); redirect('auth/login.php'); }
if (!empty($requireAdmin) && !is_admin()) { http_response_code(403); die('Access denied: admins only.'); }

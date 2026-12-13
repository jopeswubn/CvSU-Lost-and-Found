<?php
// ADD these two functions to includes/auth_check.php

/** Insert one in-app notification. Uses the caller's connection, so inside a transaction it is rolled back with it. */
function add_notification(mysqli $conn, int $user_id, ?int $claim_id, string $message): void {
    $message = mb_substr($message, 0, 255);   // avoid strict-mode "data too long" errors
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, claim_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
    $stmt->bind_param('iis', $user_id, $claim_id, $message);
    $stmt->execute();
    $stmt->close();
}

/** Notify every admin except the user ids in $skip (finder / claimant who were already notified). */
function notify_admins(mysqli $conn, ?int $claim_id, string $message, array $skip = []): void {
    $res = $conn->query("SELECT user_id FROM users WHERE role = 'admin'");
    while ($row = $res->fetch_assoc()) {
        $aid = (int)$row['user_id'];
        if (in_array($aid, $skip, true)) continue;
        add_notification($conn, $aid, $claim_id, $message);
    }
}
// Include at the top of any protected page.
// For admin-only pages set $requireAdmin = true; BEFORE including this file.
require_once __DIR__ . '/functions.php';
if (!is_logged_in()) { flash('Please log in first.', 'error'); redirect('auth/login.php'); }
if (!empty($requireAdmin) && !is_admin()) { http_response_code(403); die('Access denied: admins only.'); }

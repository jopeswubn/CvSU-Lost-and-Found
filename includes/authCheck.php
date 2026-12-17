<?php
require_once __DIR__ . '/functions.php';

/** Insert one in-app notification. Uses the caller's connection, so inside a transaction it is rolled back with it. */
function add_notification(mysqli $conn, int $user_id, ?int $claim_id, string $message, ?int $item_id = null): void {
    $message = mb_substr($message, 0, 255);   // avoid strict-mode "data too long" errors
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, claim_id, item_id, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->bind_param('iiis', $user_id, $claim_id, $item_id, $message);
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
function require_login() {
    if (!is_logged_in()) {
        flash('Please log in first.', 'error');
        redirect('auth/login.php');
    }
}
function require_admin() {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('Access denied: admins only.');
    }
}

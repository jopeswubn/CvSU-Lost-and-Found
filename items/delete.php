<?php
// items/delete.php - delete an item (POST only).
// Owners can delete their own items; admins can delete any item.

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('items/search.php');
}

$item_id = (int)($_POST['item_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

// Only these redirect targets are allowed (prevents open redirects)
$allowed_targets = ['items/search.php', 'admin/items.php'];
$return_to = in_array($_POST['return_to'] ?? '', $allowed_targets, true) ? $_POST['return_to'] : 'items/search.php';
if ($return_to === 'admin/items.php' && !is_admin()) {
    $return_to = 'items/search.php';
}

$stmt = $conn->prepare('SELECT item_id, user_id, item_name, photo_path FROM items WHERE item_id = ?');
$stmt->bind_param('i', $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item || ((int)$item['user_id'] !== $user_id && !is_admin())) {
    set_flash('error', 'You can only delete your own reports.');
    redirect($return_to);
}

$stmt = $conn->prepare('DELETE FROM items WHERE item_id = ?');
$stmt->bind_param('i', $item_id);
$stmt->execute();
$stmt->close();

delete_photo($item['photo_path']);

log_action($conn, $user_id, 'item_deleted', 'Deleted item #' . $item_id . ' (' . $item['item_name'] . ').');
set_flash('success', 'The item report was deleted.');
redirect($return_to); // PRG

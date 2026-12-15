<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/report_helpers.php';
require_login();

// POST only: opening this URL directly (or via <img>/<a>) changes nothing.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$targets = ['search' => 'items/search.php', 'home' => 'index.php', 'admin_items' => 'admin/items.php'];
$return_key = (isset($_POST['return_to']) && is_string($_POST['return_to'])) ? $_POST['return_to'] : '';
$return = $targets[$return_key] ?? 'index.php';          // whitelisted redirect target

$id = (int)($_POST['item_id'] ?? 0);
$uid = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT user_id, photo_path, item_name FROM items WHERE item_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    rpt_flash('error', 'That item no longer exists.');
    redirect($return);
}
if ((int)$row['user_id'] !== $uid && !is_admin()) {
    rpt_flash('error', 'You are not allowed to delete this item.');
    redirect($return);
}

try {
    $conn->begin_transaction();

    // Remove the item's claims first (ignored if the claims table has ON DELETE CASCADE
    // or has not been created yet by the claims module).
    try {
        $c = $conn->prepare("DELETE FROM claims WHERE item_id = ?");
        $c->bind_param('i', $id);
        $c->execute();
        $c->close();
    } catch (mysqli_sql_exception $ignored) {
    }

    $d = $conn->prepare("DELETE FROM items WHERE item_id = ?");
    $d->bind_param('i', $id);
    $d->execute();
    $d->close();

    $conn->commit();
} catch (mysqli_sql_exception $ex) {
    $conn->rollback();
    rpt_flash('error', 'Could not delete the item. Please try again.');
    redirect($return);
}

rpt_delete_photo($row['photo_path']);                    // only after the DB delete succeeded
rpt_log('item_deleted', "Item #$id deleted: " . $row['item_name']);
rpt_flash('success', 'The report was deleted.');
redirect($return);

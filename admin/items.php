<?php
// admin/items.php - manage every lost/found item (change status, delete)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_id = (int)$_SESSION['user_id'];
$valid_statuses = ['open', 'claim_pending', 'claimed', 'returned', 'unclaimed'];

// ---- Change an item's status (POST). Deleting is handled by items/delete.php ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id    = (int)($_POST['item_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    if (!in_array($new_status, $valid_statuses, true)) {
        set_flash('error', 'Invalid status.');
    } else {
        $stmt = $conn->prepare('UPDATE items SET status = ? WHERE item_id = ?');
        $stmt->bind_param('si', $new_status, $item_id);
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($changed > 0) {
            log_action($conn, $admin_id, 'item_status_changed', 'Item #' . $item_id . ' status set to ' . $new_status . '.');
            set_flash('success', 'Item status updated.');
        } else {
            set_flash('info', 'Nothing changed.');
        }
    }
    redirect('admin/items.php'); // PRG
}

// ---- Filters ----
$type   = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$status = in_array($_GET['status'] ?? '', $valid_statuses, true) ? $_GET['status'] : '';

$where = ['1 = 1'];
$types = '';
$params = [];
if ($type !== '')   { $where[] = 'i.report_type = ?'; $types .= 's'; $params[] = $type; }
if ($status !== '') { $where[] = 'i.status = ?';      $types .= 's'; $params[] = $status; }

$stmt = $conn->prepare("SELECT i.item_id, i.item_name, i.report_type, i.status, i.date_time,
        c.category_name, l.location_name, u.full_name AS reporter_name
    FROM items i
    JOIN categories c ON c.category_id = i.category_id
    JOIN locations l  ON l.location_id = i.location_id
    JOIN users u      ON u.user_id = i.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY i.created_at DESC, i.item_id DESC
    LIMIT 200");
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Manage Items';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('items');
?>
<div class="section-head">
    <h1>All items</h1>
    <form method="get" action="" class="btn-group">
        <select name="type" style="width:auto;">
            <option value="">All types</option>
            <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
            <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
        <select name="status" style="width:auto;">
            <option value="">All statuses</option>
            <?php foreach ($valid_statuses as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-small">Filter</button>
    </form>
</div>

<?php if (empty($items)): ?>
    <div class="empty-state">No items found.</div>
<?php else: ?>
    <p class="muted small">Showing up to 200 most recent items.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Type</th><th>Item</th><th>Reporter</th><th>Category</th><th>Location</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= (int)$item['item_id'] ?></td>
                    <td><span class="tag <?= $item['report_type'] === 'lost' ? 'tag-lost' : 'tag-found' ?>"><?= e(ucfirst($item['report_type'])) ?></span></td>
                    <td><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item['item_id'] ?>"><?= e($item['item_name']) ?></a></td>
                    <td><?= e($item['reporter_name']) ?></td>
                    <td><?= e($item['category_name']) ?></td>
                    <td><?= e($item['location_name']) ?></td>
                    <td><?= e(format_dt($item['date_time'])) ?></td>
                    <td>
                        <form class="inline-form" method="post" action="">
                            <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
                            <select name="status" style="width:auto;padding:4px;">
                                <?php foreach ($valid_statuses as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $item['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-small btn-outline">Save</button>
                        </form>
                    </td>
                    <td>
                        <form class="inline-form" method="post" action="<?= BASE_URL ?>/items/delete.php" data-confirm="Delete this item and its claims permanently?">
                            <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
                            <input type="hidden" name="return_to" value="admin/items.php">
                            <button type="submit" class="btn btn-small btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

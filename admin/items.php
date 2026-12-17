<?php

require_once __DIR__ . '/../includes/authCheck.php';
require_admin();

$statuses = ['open', 'claim_pending', 'claimed', 'returned', 'unclaimed'];
$types    = ['lost', 'found'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id    = (int)($_POST['item_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    if (!in_array($new_status, $statuses, true)) {                  // whitelist
        set_flash('error', 'Invalid status.');
        redirect('admin/items.php');
    }

    $stmt = $conn->prepare("SELECT item_name, status FROM items WHERE item_id = ?");
    $stmt->bind_param('i', $item_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) {
        set_flash('error', 'Item not found.');
    } elseif ($item['status'] === $new_status) {
        set_flash('success', 'Status unchanged.');
    } else {
        $stmt = $conn->prepare("UPDATE items SET status = ? WHERE item_id = ?");
        $stmt->bind_param('si', $new_status, $item_id);
        $stmt->execute();
        $stmt->close();
        log_action($conn, (int)$_SESSION['user_id'], 'item_status_changed', "Item #$item_id '{$item['item_name']}': {$item['status']} -> $new_status");
        set_flash('success', 'Item status updated.');
    }
   
    $back = http_build_query(array_filter([
        'type'   => $_POST['f_type'] ?? '',
        'status' => $_POST['f_status'] ?? '',
    ]));
    redirect('admin/items.php' . ($back ? '?' . $back : ''));
}


$f_type   = in_array($_GET['type'] ?? '', $types, true)    ? $_GET['type']   : '';
$f_status = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';

$where = []; $params = []; $bind = '';
if ($f_type !== '')   { $where[] = 'i.report_type = ?'; $params[] = $f_type;   $bind .= 's'; }
if ($f_status !== '') { $where[] = 'i.status = ?';      $params[] = $f_status; $bind .= 's'; }

$sql = "SELECT i.item_id, i.item_name, i.photo_path, i.report_type, i.status, i.date_time, u.full_name
        FROM items i JOIN users u ON u.user_id = i.user_id"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY i.item_id DESC";
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($bind, ...$params); }
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Manage Items';
include __DIR__ . '/../includes/header.php';
?>
<h1>Items</h1>

<form method="get" class="filter-form">
    <select name="type">
        <option value="">All types</option>
        <?php foreach ($types as $t): ?>
            <option value="<?= $t ?>" <?= $f_type === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= $s ?>" <?= $f_status === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Filter</button>
    <a href="<?= BASE_URL ?>/admin/items.php" class="btn btn-secondary">Reset</a>
</form>

<p><?= count($items) ?> item(s) found.</p>

<div class="table-wrap">
<table class="admin-items-table">
    <thead><tr><th>ID</th><th>Photo</th><th>Item</th><th>Type</th><th>Reported by</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$items): ?>
        <tr><td colspan="8">No items match these filters.</td></tr>
    <?php else: foreach ($items as $it): ?>
        <tr>
            <td><?= (int)$it['item_id'] ?></td>
            <td><img class="table-thumb zoomable-image" src="<?= e(photo_url($it['photo_path'])) ?>" alt="<?= e($it['item_name']) ?>"></td>
            <td><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$it['item_id'] ?>"><?= e($it['item_name']) ?></a></td>
            <td><?= e(ucfirst($it['report_type'])) ?></td>
            <td><?= e($it['full_name']) ?></td>
            <td><?= e(format_dt($it['date_time'])) ?></td>
            <td>
                <form method="post" class="inline-form">
                    <input type="hidden" name="item_id" value="<?= (int)$it['item_id'] ?>">
                    <input type="hidden" name="f_type" value="<?= e($f_type) ?>">
                    <input type="hidden" name="f_status" value="<?= e($f_status) ?>">
                    <select name="status">
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s ?>" <?= $it['status'] === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-small">Save</button>
                </form>
            </td>
            <td>
                <form method="post" action="<?= BASE_URL ?>/items/delete.php" class="inline-form"
                      data-confirm="Delete this item, its claims and its photo?">
                    <input type="hidden" name="item_id" value="<?= (int)$it['item_id'] ?>">
                    <input type="hidden" name="return_to" value="admin/items.php">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

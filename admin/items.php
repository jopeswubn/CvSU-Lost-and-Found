<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$filter = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT i.*, c.category_name, l.location_name, u.full_name
        FROM items i
        JOIN categories c ON c.category_id=i.category_id
        JOIN locations l ON l.location_id=i.location_id
        JOIN users u ON u.user_id=i.user_id";
$params = [];
$types = '';
if ($filter !== '') {
    $sql .= ' WHERE i.item_name LIKE ? OR i.description LIKE ?';
    $like = '%' . $filter . '%';
    $params = [$like, $like];
    $types = 'ss';
}
$sql .= ' ORDER BY i.created_at DESC';
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Manage Items';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('items');
?>
<h1>Items</h1>
<form method="get" class="btn-group">
  <input type="search" name="q" value="<?= e($filter) ?>" placeholder="Search items">
  <button class="btn" type="submit">Search</button>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Category</th><th>Location</th><th>Reported by</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item['item_id'] ?>"><?= e($item['item_name']) ?></a></td>
        <td><?= e(ucfirst($item['report_type'])) ?></td>
        <td><?= status_badge($item['status']) ?></td>
        <td><?= e($item['category_name']) ?></td>
        <td><?= e($item['location_name']) ?></td>
        <td><?= e($item['full_name']) ?></td>
        <td>
          <form method="post" action="<?= BASE_URL ?>/items/delete.php" onsubmit="return confirm('Delete this report?');">
            <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
            <input type="hidden" name="return_to" value="admin_items">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
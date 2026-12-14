<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$counts = [];
foreach ([
    'items' => 'SELECT COUNT(*) AS n FROM items',
    'open_items' => "SELECT COUNT(*) AS n FROM items WHERE status='open'",
    'claims' => 'SELECT COUNT(*) AS n FROM claims',
    'pending_claims' => "SELECT COUNT(*) AS n FROM claims WHERE claim_status='pending'",
    'users' => 'SELECT COUNT(*) AS n FROM users',
] as $key => $sql) {
    $counts[$key] = (int)$conn->query($sql)->fetch_assoc()['n'];
}

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('dashboard');
?>
<h1>Admin Dashboard</h1>
<div class="stats-grid">
  <div class="card"><strong><?= $counts['items'] ?></strong><span>Items</span></div>
  <div class="card"><strong><?= $counts['open_items'] ?></strong><span>Open items</span></div>
  <div class="card"><strong><?= $counts['claims'] ?></strong><span>Claims</span></div>
  <div class="card"><strong><?= $counts['pending_claims'] ?></strong><span>Pending claims</span></div>
  <div class="card"><strong><?= $counts['users'] ?></strong><span>Users</span></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
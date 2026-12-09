<?php
// admin/logs.php - read-only audit log with keyword filter and pagination

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$q        = trim($_GET['q'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;

$where  = '1 = 1';
$types  = '';
$params = [];
if ($q !== '') {
    $where  = '(a.action LIKE ? OR a.details LIKE ? OR u.full_name LIKE ?)';
    $like   = '%' . addcslashes($q, '%_\\') . '%';
    $types  = 'sss';
    $params = [$like, $like, $like];
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.user_id = a.user_id WHERE $where");
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_logs);
$stmt->fetch();
$stmt->close();

$total_pages = max(1, (int)ceil($total_logs / $per_page));
$page   = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$stmt = $conn->prepare("SELECT a.*, u.full_name
    FROM audit_logs a
    LEFT JOIN users u ON u.user_id = a.user_id
    WHERE $where
    ORDER BY a.created_at DESC, a.log_id DESC
    LIMIT ? OFFSET ?");
$all_types  = $types . 'ii';
$all_params = array_merge($params, [$per_page, $offset]);
$stmt->bind_param($all_types, ...$all_params);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Audit Logs';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('logs');
?>
<div class="section-head">
    <h1>Audit logs</h1>
    <form method="get" action="" class="btn-group">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search logs" style="width:220px;">
        <button type="submit" class="btn btn-small">Search</button>
    </form>
</div>

<?php if (empty($logs)): ?>
    <div class="empty-state">No log entries found.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= (int)$log['log_id'] ?></td>
                    <td><?= e(format_dt($log['created_at'])) ?></td>
                    <td><?= e($log['full_name'] ?? 'Deleted user') ?></td>
                    <td><?= e($log['action']) ?></td>
                    <td><?= e($log['details']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total_pages > 1): ?>
        <nav class="pagination">
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                <?php if ($p === $page): ?><span class="current"><?= $p ?></span>
                <?php else: ?><a href="?<?= e(http_build_query(['q' => $q, 'page' => $p])) ?>"><?= $p ?></a><?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

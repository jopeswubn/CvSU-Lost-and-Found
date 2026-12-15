<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    if ($userId > 0 && in_array($role, ['user', 'admin'], true) && $userId !== (int)$_SESSION['user_id']) {
        $stmt = $conn->prepare('UPDATE users SET role=? WHERE user_id=?');
        $stmt->bind_param('si', $role, $userId);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'User role updated.');
    }
    redirect('admin/users.php');
}

$users = $conn->query('SELECT user_id, full_name, email, role, created_at FROM users ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
$page_title = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('users');
?>
<h1>Users</h1>
<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($users as $user): ?>
      <tr>
        <td><?= e($user['full_name']) ?></td>
        <td><?= e($user['email']) ?></td>
        <td><?= e(ucfirst($user['role'])) ?></td>
        <td><?= e(format_dt($user['created_at'])) ?></td>
        <td>
          <?php if ((int)$user['user_id'] !== (int)$_SESSION['user_id']): ?>
            <form method="post" class="btn-group">
              <input type="hidden" name="user_id" value="<?= (int)$user['user_id'] ?>">
              <select name="role">
                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
              </select>
              <button class="btn btn-sm" type="submit">Update</button>
            </form>
          <?php else: ?>
            <span class="muted">Current admin</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
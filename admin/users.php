<?php
// admin/users.php - view users, change roles, delete users

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($user_id === $admin_id) {
        // Prevents locking yourself (and possibly everyone) out
        set_flash('error', 'You cannot change or delete your own account here.');
    } else {
        $stmt = $conn->prepare('SELECT user_id, full_name, email FROM users WHERE user_id = ?');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$target) {
            set_flash('error', 'User not found.');
        } elseif ($action === 'change_role') {
            $new_role = $_POST['role'] ?? '';
            if (!in_array($new_role, ['user', 'admin'], true)) {
                set_flash('error', 'Invalid role.');
            } else {
                $stmt = $conn->prepare('UPDATE users SET role = ? WHERE user_id = ?');
                $stmt->bind_param('si', $new_role, $user_id);
                $stmt->execute();
                $stmt->close();
                log_action($conn, $admin_id, 'role_changed', 'Changed role of user #' . $user_id . ' (' . $target['email'] . ') to ' . $new_role . '.');
                set_flash('success', 'Role updated for ' . $target['full_name'] . '.');
            }
        } elseif ($action === 'delete_user') {
            // Remember photo files so they can be removed from disk
            $stmt = $conn->prepare('SELECT photo_path FROM items WHERE user_id = ? AND photo_path IS NOT NULL');
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $photos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $stmt = $conn->prepare('DELETE FROM users WHERE user_id = ?');
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->close();

            foreach ($photos as $photo) { delete_photo($photo['photo_path']); }

            // Items whose only pending claim belonged to the deleted user become open again
            $conn->query("UPDATE items SET status = 'open'
                WHERE status = 'claim_pending'
                AND item_id NOT IN (SELECT item_id FROM claims WHERE claim_status = 'pending')");

            log_action($conn, $admin_id, 'user_deleted', 'Deleted user #' . $user_id . ' (' . $target['email'] . ').');
            set_flash('success', 'User deleted: ' . $target['full_name'] . '.');
        }
    }
    redirect('admin/users.php'); // PRG
}

$users = $conn->query("SELECT u.*,
        (SELECT COUNT(*) FROM items  WHERE user_id = u.user_id)     AS item_count,
        (SELECT COUNT(*) FROM claims WHERE claimant_id = u.user_id) AS claim_count
    FROM users u ORDER BY u.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('users');
?>
<h1>Users</h1>
<div class="table-wrap">
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>E-mail</th><th>Role</th><th>Reports</th><th>Claims</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['user_id'] ?></td>
                <td><?= e($u['full_name']) ?><?= (int)$u['user_id'] === $admin_id ? ' <span class="muted small">(you)</span>' : '' ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e(ucfirst($u['role'])) ?></td>
                <td><?= (int)$u['item_count'] ?></td>
                <td><?= (int)$u['claim_count'] ?></td>
                <td><?= e(format_dt($u['created_at'])) ?></td>
                <td>
                    <?php if ((int)$u['user_id'] !== $admin_id): ?>
                        <div class="btn-group">
                            <form class="inline-form" method="post" action="">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                <select name="role" style="width:auto;padding:4px;">
                                    <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                                <button type="submit" class="btn btn-small btn-outline">Save</button>
                            </form>
                            <form class="inline-form" method="post" action="" data-confirm="Delete this user and ALL of their reports and claims?">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">Delete</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <span class="muted small">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

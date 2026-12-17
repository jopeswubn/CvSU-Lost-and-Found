<?php

require_once __DIR__ . '/../includes/authCheck.php';
require_admin();

$me = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target = (int)($_POST['user_id'] ?? 0);

    
    if ($target === $me) {
        set_flash('error', 'You cannot change or delete your own account.');
        redirect('admin/users.php');
    }

    $stmt = $conn->prepare("SELECT full_name, role FROM users WHERE user_id = ?");
    $stmt->bind_param('i', $target);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        set_flash('error', 'User not found.');
        redirect('admin/users.php');
    }

    if ($action === 'change_role') {
        $new_role = $_POST['role'] ?? '';
        if (!in_array($new_role, ['user', 'admin'], true)) {       // whitelist
            set_flash('error', 'Invalid role.');
            redirect('admin/users.php');
        }
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->bind_param('si', $new_role, $target);
        $stmt->execute();
        $stmt->close();
        log_action($conn, $me, 'role_changed', "User #$target ({$user['full_name']}): {$user['role']} -> $new_role");
        set_flash('success', 'Role updated.');
        redirect('admin/users.php');
    }

    if ($action === 'delete_user') {
        // Collect photo files first; delete them only after the DB commit succeeds
        $stmt = $conn->prepare("SELECT photo_path FROM items WHERE user_id = ? AND photo_path IS NOT NULL");
        $stmt->bind_param('i', $target);
        $stmt->execute();
        $photos = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'photo_path');
        $stmt->close();
        $stmt = $conn->prepare("SELECT proof_photo FROM claims
            WHERE proof_photo IS NOT NULL
              AND (claimant_id = ? OR item_id IN (SELECT item_id FROM items WHERE user_id = ?))");
        $stmt->bind_param('ii', $target, $target);
        $stmt->execute();
        $proof_photos = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'proof_photo');
        $stmt->close();

        $run = function (string $sql) use ($conn, $target) {
            $s = $conn->prepare($sql);
            $s->bind_param('i', $target);
            $s->execute();
            $s->close();
        };

        try {
            $conn->begin_transaction();
            $run("DELETE FROM notifications WHERE user_id = ?");
            $run("UPDATE claims SET reviewed_by = NULL WHERE reviewed_by = ?");
            $run("DELETE FROM claims WHERE item_id IN (SELECT item_id FROM items WHERE user_id = ?)");
            $run("DELETE FROM claims WHERE claimant_id = ?");
            $run("DELETE FROM items WHERE user_id = ?");
            $run("DELETE FROM users WHERE user_id = ?");
            // Fix items left in claim_pending with no pending claims
            $conn->query("UPDATE items SET status = 'open'
                          WHERE status = 'claim_pending'
                            AND NOT EXISTS (SELECT 1 FROM claims c
                                            WHERE c.item_id = items.item_id AND c.claim_status = 'pending')");
            $conn->commit();
        } catch (Throwable $ex) {
            $conn->rollback();
            set_flash('error', 'Could not delete the user. Nothing was changed.');
            redirect('admin/users.php');
        }

        foreach ($photos as $p) { delete_photo($p); }
        foreach ($proof_photos as $proof_photo) { delete_photo($proof_photo); }
        log_action($conn, $me, 'user_deleted', "Deleted user #$target ({$user['full_name']})");
        set_flash('success', 'User and all related records were deleted.');
        redirect('admin/users.php');
    }

    set_flash('error', 'Unknown action.');
    redirect('admin/users.php');
}

$users = $conn->query("
    SELECT u.user_id, u.full_name, u.email, u.role,
           (SELECT COUNT(*) FROM items  i WHERE i.user_id = u.user_id)     AS report_count,
           (SELECT COUNT(*) FROM claims c WHERE c.claimant_id = u.user_id) AS claim_count
    FROM users u
    ORDER BY u.user_id")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>
<h1>Users</h1>
<div class="table-wrap">
<table class="admin-users-table">
    <thead><tr><th>ID</th><th>Name</th><th>E-mail</th><th>Reports</th><th>Claims</th><th>Role</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $is_me = ((int)$u['user_id'] === $me); ?>
        <tr>
            <td><?= (int)$u['user_id'] ?></td>
            <td><?= e($u['full_name']) ?><?= $is_me ? ' <small>(you)</small>' : '' ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= (int)$u['report_count'] ?></td>
            <td><?= (int)$u['claim_count'] ?></td>
            <?php if ($is_me): ?>
                <td><?= e($u['role']) ?></td><td>—</td>
            <?php else: ?>
                <td>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="action" value="change_role">
                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                        <select name="role">
                            <?php foreach (['user', 'admin'] as $r): ?>
                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-small">Save</button>
                    </form>
                </td>
                <td>
                    <form method="post" class="inline-form"
                          data-confirm="Delete this user and ALL their reports, claims and photos?">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
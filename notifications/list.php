<?php
// notifications/list.php - in-app notifications and "mark as read"

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$user_id = (int)$_SESSION['user_id'];

// ---- Handle "mark as read" actions (POST), then redirect (PRG) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_one') {
        $notification_id = (int)($_POST['notification_id'] ?? 0);
        // user_id in the WHERE clause: users can only change their own notifications
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $notification_id, $user_id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Notification marked as read.');
    } elseif ($action === 'mark_all') {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'All notifications marked as read.');
    }
    redirect('notifications/list.php');
}

$stmt = $conn->prepare("SELECT n.*, cl.item_id
    FROM notifications n
    LEFT JOIN claims cl ON cl.claim_id = n.claim_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC, n.notification_id DESC
    LIMIT 100");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$unread_total = 0;
foreach ($notifications as $n) {
    if (!(int)$n['is_read']) { $unread_total++; }
}

$page_title = 'Notifications';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <h1>Notifications</h1>
    <?php if ($unread_total > 0): ?>
        <form method="post" action="">
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-small btn-outline">Mark all as read</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
    <div class="empty-state">You have no notifications.</div>
<?php else: ?>
    <?php foreach ($notifications as $n): ?>
        <div class="notif <?= (int)$n['is_read'] ? '' : 'unread' ?>">
            <div>
                <?= e($n['message']) ?><br>
                <span class="muted small"><?= e(format_dt($n['created_at'])) ?>
                    <?php if ($n['item_id']): ?> &middot; <a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$n['item_id'] ?>">View item</a><?php endif; ?>
                </span>
            </div>
            <?php if (!(int)$n['is_read']): ?>
                <form method="post" action="">
                    <input type="hidden" name="action" value="mark_one">
                    <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
                    <button type="submit" class="btn btn-small">Mark read</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

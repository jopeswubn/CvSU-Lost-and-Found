<?php
// notifications/list.php - list notifications, mark one / all as read
require_once __DIR__ . '/../includes/authCheck.php';
require_login();

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_one') {
        $nid = (int)($_POST['notification_id'] ?? 0);
        // user_id in the WHERE clause: foreign ids affect zero rows
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
        $stmt->bind_param('ii', $nid, $uid);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Notification marked as read.');
    } elseif ($action === 'mark_all') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'All notifications marked as read.');
    }
    redirect('/notifications/list.php');
}

$stmt = $conn->prepare("SELECT n.notification_id, n.message, n.is_read, n.created_at, COALESCE(n.item_id, c.item_id) AS item_id
    FROM notifications n
    LEFT JOIN claims c ON c.claim_id = n.claim_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC, n.notification_id DESC
    LIMIT 100");
$stmt->bind_param('i', $uid);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$unread = 0;
foreach ($notes as $n) { if (!(int)$n['is_read']) $unread++; }

$page_title = 'Notifications';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h1>Notifications</h1>
    <?php if ($unread > 0): ?>
        <form method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-outline">Mark all as read</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($notes)): ?>
    <div class="empty-state">You have no notifications yet.</div>
<?php else: ?>
    <?php foreach ($notes as $n): ?>
        <div class="notif <?= (int)$n['is_read'] ? '' : 'unread' ?>">
            <?php if (!empty($n['item_id'])): ?>
                <a class="notif-link" href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$n['item_id'] ?>">
                    <span class="notif-message"><?= e($n['message']) ?></span>
                    <small class="muted"><?= e(format_dt($n['created_at'])) ?></small>
                </a>
            <?php else: ?>
                <div class="notif-link">
                    <span class="notif-message"><?= e($n['message']) ?></span>
                    <small class="muted"><?= e(format_dt($n['created_at'])) ?></small>
                </div>
            <?php endif; ?>
            <?php if (!(int)$n['is_read']): ?>
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_one">
                    <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
                    <button type="submit" class="mark-read-link">Mark read</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

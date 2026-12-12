<?php
// ADD to includes/header.php, before the nav is printed (only for logged-in users)
$unread_count = 0;
if (is_logged_in()) {
    $hid = (int)$_SESSION['user_id'];
    $hs = $conn->prepare("SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0");
    $hs->bind_param('i', $hid);
    $hs->execute();
    $unread_count = (int)$hs->get_result()->fetch_assoc()['n'];
    $hs->close();
}
?>
<!-- Inside the nav link list: -->
<a href="<?= BASE_URL ?>/notifications/list.php">Notifications
    <?php if ($unread_count > 0): ?><span class="nav-badge"><?= $unread_count ?></span><?php endif; ?>
</a>
<a href="<?= BASE_URL ?>/claims/my_claims.php">My Claims</a>

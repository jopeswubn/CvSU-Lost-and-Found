<?php
// includes/header.php - shared <head>, navigation bar and flash message.
// Set $page_title before including this file.
require_once __DIR__ . '/auth_check.php';

$page_title   = $page_title ?? 'Lost & Found';
$unread_count = 0;

if (is_logged_in()) {
    $header_user_id = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->bind_param('i', $header_user_id);
    $stmt->execute();
    $stmt->bind_result($unread_count);
    $stmt->fetch();
    $stmt->close();
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Lost &amp; Found</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= BASE_URL ?>/index.php">CvSU Lost &amp; Found</a>
        <nav class="main-nav">
            <a href="<?= BASE_URL ?>/index.php">Home</a>
            <a href="<?= BASE_URL ?>/items/search.php">Browse Items</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/items/report_lost.php">Report Lost</a>
                <a href="<?= BASE_URL ?>/items/report_found.php">Report Found</a>
                <a href="<?= BASE_URL ?>/claims/my_claims.php">My Claims</a>
                <a href="<?= BASE_URL ?>/notifications/list.php">Notifications
                    <?php if ($unread_count > 0): ?><span class="nav-badge"><?= (int)$unread_count ?></span><?php endif; ?>
                </a>
                <?php if (is_admin()): ?>
                    <a href="<?= BASE_URL ?>/admin/dashboard.php">Admin</a>
                <?php endif; ?>
                <span class="nav-user"><?= e($_SESSION['full_name']) ?></span>
                <a class="btn btn-small btn-outline" href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php">Login</a>
                <a class="btn btn-small" href="<?= BASE_URL ?>/auth/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php
require_once __DIR__ . '/functions.php';
$page_title = $page_title ?? ($pageTitle ?? 'Lost & Found');
$unread = 0;
if (is_logged_in()) {
    $uid = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT COUNT(*) AS n FROM notifications WHERE user_id=? AND is_read=0');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $unread = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
}
$B = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> | Lost &amp; Found</title>
<link rel="stylesheet" href="<?= $B ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav">
    <a class="brand" href="<?= $B ?>/index.php">Lost &amp; Found</a>
    <nav id="menu">
      <a href="<?= $B ?>/index.php">Home</a>
      <a href="<?= $B ?>/items/search.php">Browse</a>
      <?php if (is_logged_in()): ?>
        <a href="<?= $B ?>/items/report_lost.php">Report Lost</a>
        <a href="<?= $B ?>/items/report_found.php">Report Found</a>
        <a href="<?= $B ?>/claims/my_claims.php">My Claims</a>
        <a href="<?= $B ?>/notifications/list.php">Notifications<?php if ($unread): ?> <span class="badge"><?= $unread ?></span><?php endif; ?></a>
        <?php if (is_admin()): ?>
          <span class="nav-sep">Admin</span>
          <a href="<?= $B ?>/admin/dashboard.php">Dashboard</a>
          <a href="<?= $B ?>/admin/items.php">Items</a>
          <a href="<?= $B ?>/admin/claims.php">Claims</a>
          <a href="<?= $B ?>/admin/users.php">Users</a>
          <a href="<?= $B ?>/admin/logs.php">Logs</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline" href="<?= $B ?>/auth/logout.php">Logout (<?= e($_SESSION['name']) ?>)</a>
      <?php else: ?>
        <a href="<?= $B ?>/auth/login.php">Login</a>
        <a class="btn btn-sm" href="<?= $B ?>/auth/register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php show_flash(); ?>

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
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Lost & Found';
$unread = 0;
if (is_logged_in()) {
    $s = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $s->execute([$_SESSION['user_id']]);
    $unread = (int)$s->fetchColumn();
}
$B = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Lost &amp; Found</title>
<link rel="stylesheet" href="<?= $B ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav">
    <a class="brand" href="<?= $B ?>/index.php">🔎 Lost &amp; Found</a>
    <button class="nav-toggle" type="button" aria-label="Menu">☰</button>
    <nav id="menu">
      <a href="<?= $B ?>/index.php">Home</a>
      <a href="<?= $B ?>/items/search.php">Browse</a>
      <?php if (is_logged_in()): ?>
        <a href="<?= $B ?>/items/formLost.php">Report Lost</a>
        <a href="<?= $B ?>/items/formFound.php">Report Found</a>
        <a href="<?= $B ?>/claims/myClaim.php">My Claims</a>
        <a href="<?= $B ?>/notifications/list.php">Notifications<?php if ($unread): ?> <span class="badge"><?= $unread ?></span><?php endif; ?></a>
        <?php if (is_admin()): ?>
          <span class="nav-sep">Admin</span>
          <a href="<?= $B ?>/admin/dashboard.php">Dashboard</a>
          <a href="<?= $B ?>/admin/items.php">Items</a>
          <a href="<?= $B ?>/admin/claims.php">Claims</a>
          <a href="<?= $B ?>/admin/users.php">Users</a>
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

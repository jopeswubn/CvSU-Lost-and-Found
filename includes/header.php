<?php
require_once __DIR__ . '/functions.php';
$page_title = $page_title ?? ($pageTitle ?? 'CvSU Lost & Found');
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
$search_query = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '';
$is_browse_page = isset($filters, $categories, $locations);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
  try {
    document.documentElement.dataset.theme = localStorage.getItem('lostfound-theme') || 'light';
  } catch (error) {}
</script>
<title><?= e($page_title) ?> | CvSU Lost &amp; Found</title>
<link rel="stylesheet" href="<?= $B ?>/assets/css/style.css?v=20261216">
</head>
<body>
<aside class="app-sidebar">
  <a class="brand" href="<?= $B ?>/index.php">CvSU Lost &amp; Found</a>
  <nav id="menu" aria-label="Main navigation">
    <a href="<?= $B ?>/index.php">Home</a>
    <a href="<?= $B ?>/items/search.php">Browse items</a>
    <?php if (is_logged_in()): ?>
      <a href="<?= $B ?>/items/report_lost.php">Report lost</a>
      <a href="<?= $B ?>/items/report_found.php">Report found</a>
      <a href="<?= $B ?>/claims/my_claims.php">My claims</a>
      <a href="<?= $B ?>/claims/review.php">Claims to review</a>
      <?php if (is_admin()): ?>
        <a href="<?= $B ?>/admin/dashboard.php">Admin dashboard</a>
        <a href="<?= $B ?>/admin/lookups.php">Categories &amp; locations</a>
      <?php endif; ?>
    <?php else: ?>
      <a href="<?= $B ?>/items/report_lost.php">Report an item</a>
      <a href="<?= $B ?>/auth/login.php">Log in</a>
      <a href="<?= $B ?>/auth/register.php">Create account</a>
    <?php endif; ?>
  </nav>
</aside>
<header class="site-header">
  <div class="container nav">
    <form class="top-search<?= $is_browse_page ? ' top-search-browse' : '' ?>" action="<?= $B ?>/items/search.php" method="get" role="search">
      <input type="search" name="q" placeholder="Search" value="<?= e($search_query) ?>" aria-label="Search items">
      <?php if ($is_browse_page): ?>
        <?php require __DIR__ . '/search_controls.php'; ?>
        <button type="submit" class="btn btn-sm search-submit">Apply</button>
        <a href="<?= $B ?>/items/search.php" class="btn btn-sm btn-outline">Reset</a>
      <?php else: ?>
        <button type="submit" class="icon-button" aria-label="Submit search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
        </button>
      <?php endif; ?>
    </form>
    <?php if (is_logged_in()): ?>
      <div class="top-actions">
        <a class="notification-link" href="<?= $B ?>/notifications/list.php" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
          <?php if ($unread): ?><span class="notification-count"><?= (int)$unread ?></span><?php endif; ?>
        </a>
        <details class="user-menu">
          <summary><?= e($_SESSION['name']) ?></summary>
          <div class="user-menu-panel">
            <button type="button" class="theme-toggle" id="theme-toggle">Use dark theme</button>
            <a href="<?= $B ?>/auth/logout.php">Log out</a>
          </div>
        </details>
      </div>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php show_flash(); ?>

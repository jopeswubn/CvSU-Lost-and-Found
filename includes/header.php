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
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
$is_auth_page = in_array($current_page, ['login.php', 'register.php'], true);
$navigation_items = [
    ['index.php', 'Home', 'homeIcon.png'],
    ['items/search.php', 'Browse items', 'browseItemsIcon.svg'],
];
$admin_navigation_items = [];
if (is_logged_in()) {
    $navigation_items[] = ['items/reportLost.php', 'Report lost', 'reportIcon.png'];
    $navigation_items[] = ['items/reportFound.php', 'Report found', 'reportIcon.png'];
    $navigation_items[] = ['claims/myClaims.php', 'My claims', 'claimsIcon.png'];
    $navigation_items[] = ['claims/review.php', 'Claims to review', 'claimsToReviewIcon.png'];
    if (is_admin()) {
        $admin_navigation_items = [
            ['admin/dashboard.php', 'Dashboard', 'dashboardIcon.png'],
            ['admin/items.php', 'Items', 'itemsIcon.png'],
            ['admin/claims.php', 'Claims', 'claimsToReviewIcon.png'],
            ['admin/users.php', 'Users', 'loginIcon.png'],
            ['admin/logs.php', 'Logs', 'logsIcon.svg'],
        ];
    }
} else {
    $navigation_items[] = ['items/reportLost.php', 'Report an item', 'reportIcon.png'];
}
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
<link rel="stylesheet" href="<?= $B ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body<?= $is_auth_page ? ' class="auth-page"' : '' ?>>
<?php if (!$is_auth_page): ?>
<aside class="app-sidebar">
  <a class="brand" href="<?= $B ?>/index.php">
    <img src="<?= $B ?>/assets/images/cvsuLogo.png" alt="CvSU Logo" aria-hidden="true">
    <span>CvSU Lost &amp; Found</span>
  </a>
  <nav id="menu" aria-label="Main navigation">
    <?php foreach ($navigation_items as [$path, $label, $icon]): ?>
      <?php
        $is_active = $current_page === basename($path);
        if ($path === 'items/reportLost.php') $is_active = $current_page === 'reportLost.php';
        if ($path === 'items/reportFound.php') $is_active = $current_page === 'reportFound.php';
        if ($path === 'claims/myClaims.php') $is_active = $current_page === 'myClaims.php';
        if ($path === 'admin/dashboard.php') $is_active = $current_page === 'dashboard.php';
      ?>
      <a href="<?= $B ?>/<?= e($path) ?>"<?= $is_active ? ' class="active" aria-current="page"' : '' ?>>
        <img src="<?= $B ?>/assets/images/<?= e($icon) ?>" alt="" aria-hidden="true">
        <span><?= e($label) ?></span>
      </a>
    <?php endforeach; ?>
    <?php if ($admin_navigation_items): ?>
      <hr class="sidebar-divider">
      <span class="sidebar-section-label">Admin dashboard</span>
      <?php foreach ($admin_navigation_items as [$path, $label, $icon]): ?>
        <?php $is_active = $current_page === basename($path); ?>
        <a href="<?= $B ?>/<?= e($path) ?>"<?= $is_active ? ' class="active" aria-current="page"' : '' ?>>
          <img src="<?= $B ?>/assets/images/<?= e($icon) ?>" alt="" aria-hidden="true">
          <span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </nav>
</aside>
<header class="site-header">
  <div class="container nav">
    <form class="top-search<?= $is_browse_page ? ' top-search-browse' : '' ?>" action="<?= $B ?>/items/search.php" method="get" role="search">
      <input type="search" name="q" placeholder="Search" value="<?= e($search_query) ?>" aria-label="Search items">
      <?php if ($is_browse_page): ?>
        <?php require __DIR__ . '/searchControls.php'; ?>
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
          <img src="<?= $B ?>/assets/images/notificationIcon.png" alt="" aria-hidden="true">
          <?php if ($unread): ?><span class="notification-count"><?= (int)$unread ?></span><?php endif; ?>
        </a>
        <details class="user-menu">
          <summary><?= e($_SESSION['name']) ?><img src="<?= $B ?>/assets/images/dropdownIcon.png" alt="" aria-hidden="true"></summary>
          <div class="user-menu-panel">
            <button type="button" class="theme-toggle" id="theme-toggle"><img src="<?= $B ?>/assets/images/darkThemeIcon.png" alt="" aria-hidden="true"><span>Dark theme</span></button>
            <a href="<?= $B ?>/auth/logout.php"><img src="<?= $B ?>/assets/images/logoutIcon.svg" alt="" aria-hidden="true">Log out</a>
          </div>
        </details>
      </div>
    <?php else: ?>
      <div class="top-actions">
        <a class="login-link" href="<?= $B ?>/auth/login.php">
          <img src="<?= $B ?>/assets/images/loginIcon.png" alt="" aria-hidden="true">
          <span>Log in</span>
        </a>
        <a class="register-link" href="<?= $B ?>/auth/register.php">Register</a>
      </div>
    <?php endif; ?>
  </div>
</header>
<?php endif; ?>
<main class="container<?= $is_auth_page ? ' auth-main' : '' ?>">
<?php show_flash(); ?>

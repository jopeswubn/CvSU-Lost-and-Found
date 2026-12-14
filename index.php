<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Lost something? Found something?</h1>
  <p>Use the Lost and Found Management System to browse reports, submit an item report, and follow up on claims.</p>
  <?php if (!is_logged_in()): ?>
    <p>Sign in or create an account to submit reports, claim found items, and track notifications.</p>
  <?php endif; ?>
  <div class="btn-group">
    <a class="btn" href="<?= BASE_URL ?>/items/search.php">Browse items</a>
    <?php if (!is_logged_in()): ?>
      <a class="btn btn-outline" href="<?= BASE_URL ?>/auth/login.php">Log in</a>
      <a class="btn btn-outline" href="<?= BASE_URL ?>/auth/register.php">Create account</a>
    <?php endif; ?>
  </div>
</section>

<section class="feature-section">
  <h2>Available features</h2>
  <div class="feature-grid">
    <a class="feature-card" href="<?= BASE_URL ?>/items/search.php">
      <h3>Browse and search</h3>
      <p>Filter reports by keyword, type, category, location, status, date, and sort order.</p>
    </a>
    <a class="feature-card" href="<?= BASE_URL ?>/items/report_lost.php">
      <h3>Report a lost item</h3>
      <p>Submit item details, location, date, identifying marks, and contact preference.</p>
    </a>
    <a class="feature-card" href="<?= BASE_URL ?>/items/report_found.php">
      <h3>Report a found item</h3>
      <p>Submit item details, location, date, storage status, and an optional photo.</p>
    </a>
    <?php if (is_logged_in()): ?>
      <a class="feature-card" href="<?= BASE_URL ?>/claims/my_claims.php">
        <h3>My claims</h3>
        <p>Review submitted claims, proof, status, and admin remarks.</p>
      </a>
      <a class="feature-card" href="<?= BASE_URL ?>/notifications/list.php">
        <h3>Notifications</h3>
        <p>Read updates and mark individual or all notifications as read.</p>
      </a>
    <?php endif; ?>
    <?php if (is_admin()): ?>
      <a class="feature-card" href="<?= BASE_URL ?>/admin/dashboard.php">
        <h3>Admin tools</h3>
        <p>Open the dashboard to review claims, manage reports and users, and view audit logs.</p>
      </a>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
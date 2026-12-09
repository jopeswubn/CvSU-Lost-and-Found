<?php
// index.php - landing page for guests, dashboard for logged-in users

require_once __DIR__ . '/includes/auth_check.php';

// ---- Public statistics ----
$stats = $conn->query("SELECT
        COALESCE(SUM(report_type = 'lost'), 0)  AS lost_count,
        COALESCE(SUM(report_type = 'found'), 0) AS found_count,
        COALESCE(SUM(status IN ('claimed','returned')), 0) AS recovered_count
    FROM items")->fetch_assoc();

// ---- Latest reports ----
$recent_items = $conn->query("SELECT i.*, c.category_name, l.location_name
    FROM items i
    JOIN categories c ON c.category_id = i.category_id
    JOIN locations l  ON l.location_id = i.location_id
    ORDER BY i.created_at DESC, i.item_id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

// ---- Personal numbers for logged-in users ----
$my_stats = null;
if (is_logged_in()) {
    $uid = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT
            (SELECT COUNT(*) FROM items WHERE user_id = ?) AS my_reports,
            (SELECT COUNT(*) FROM claims WHERE claimant_id = ? AND claim_status = 'pending') AS my_pending_claims,
            (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0) AS my_unread");
    $stmt->bind_param('iii', $uid, $uid, $uid);
    $stmt->execute();
    $my_stats = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$page_title = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<?php if (is_logged_in()): ?>
    <h1>Welcome back, <?= e($_SESSION['full_name']) ?></h1>
    <div class="stat-grid">
        <div class="stat-card"><div class="stat-number"><?= (int)$my_stats['my_reports'] ?></div><div class="stat-label">My reports</div></div>
        <div class="stat-card"><div class="stat-number"><?= (int)$my_stats['my_pending_claims'] ?></div><div class="stat-label">My pending claims</div></div>
        <div class="stat-card"><div class="stat-number"><?= (int)$my_stats['my_unread'] ?></div><div class="stat-label">Unread notifications</div></div>
    </div>
    <div class="btn-group" style="margin-bottom:24px;">
        <a class="btn" href="<?= BASE_URL ?>/items/report_lost.php">I lost something</a>
        <a class="btn btn-success" href="<?= BASE_URL ?>/items/report_found.php">I found something</a>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/items/search.php">Browse all items</a>
    </div>
<?php else: ?>
    <section class="hero">
        <h1>Lost something? Found something?</h1>
        <p>Report lost and found items on campus, search what others have reported, and claim your belongings safely through our verification process.</p>
        <div class="btn-group">
            <a class="btn" style="background:#fff;color:#14233b;border-color:#fff;" href="<?= BASE_URL ?>/auth/register.php">Create an account</a>
            <a class="btn btn-outline" style="color:#fff;" href="<?= BASE_URL ?>/items/search.php">Browse items →</a>
        </div>
    </section>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card"><div class="stat-number"><?= (int)$stats['lost_count'] ?></div><div class="stat-label">Lost reports</div></div>
    <div class="stat-card"><div class="stat-number"><?= (int)$stats['found_count'] ?></div><div class="stat-label">Found reports</div></div>
    <div class="stat-card"><div class="stat-number"><?= (int)$stats['recovered_count'] ?></div><div class="stat-label">Items reunited with owners</div></div>
</div>

<div class="section-head">
    <h2>Latest reports</h2>
    <a href="<?= BASE_URL ?>/items/search.php">See all &rarr;</a>
</div>

<?php if (empty($recent_items)): ?>
    <div class="empty-state">No items have been reported yet.</div>
<?php else: ?>
    <div class="item-grid">
        <?php foreach ($recent_items as $item) { render_item_card($item); } ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

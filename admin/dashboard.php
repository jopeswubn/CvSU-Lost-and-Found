<?php
// admin/dashboard.php - key numbers (SQL aggregates)

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

// Lost vs found, and how many items were recovered
$item_stats = $conn->query("SELECT
        COUNT(*) AS total_items,
        COALESCE(SUM(report_type = 'lost'), 0)  AS lost_count,
        COALESCE(SUM(report_type = 'found'), 0) AS found_count,
        COALESCE(SUM(status IN ('claimed','returned')), 0) AS recovered_count
    FROM items")->fetch_assoc();

// Counts for users and claims
$user_count     = (int)$conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
$pending_claims = (int)$conn->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'")->fetch_row()[0];

// Average time between submitting a claim and an admin resolving it (in minutes)
$avg_minutes = $conn->query('SELECT AVG(TIMESTAMPDIFF(MINUTE, submitted_at, resolved_at)) FROM claims WHERE resolved_at IS NOT NULL')->fetch_row()[0];

// Locations with the most LOST items
$top_locations = $conn->query("SELECT l.location_name, l.zone, COUNT(*) AS lost_total
    FROM items i
    JOIN locations l ON l.location_id = i.location_id
    WHERE i.report_type = 'lost'
    GROUP BY l.location_id, l.location_name, l.zone
    ORDER BY lost_total DESC, l.location_name ASC
    LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// How many items are in each status
$status_rows = $conn->query('SELECT status, COUNT(*) AS total FROM items GROUP BY status ORDER BY total DESC')->fetch_all(MYSQLI_ASSOC);

$recovery_rate = $item_stats['found_count'] > 0
    ? round(($item_stats['recovered_count'] / $item_stats['found_count']) * 100)
    : 0;

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('dashboard');
?>
<h1>Admin dashboard</h1>

<div class="stat-grid">
    <div class="stat-card"><div class="stat-number"><?= (int)$item_stats['lost_count'] ?></div><div class="stat-label">Lost reports</div></div>
    <div class="stat-card"><div class="stat-number"><?= (int)$item_stats['found_count'] ?></div><div class="stat-label">Found reports</div></div>
    <div class="stat-card"><div class="stat-number"><?= (int)$item_stats['recovered_count'] ?></div><div class="stat-label">Claimed / recovered items</div></div>
    <div class="stat-card"><div class="stat-number"><?= (int)$pending_claims ?></div><div class="stat-label">Claims awaiting review</div></div>
    <div class="stat-card"><div class="stat-number"><?= (int)$user_count ?></div><div class="stat-label">Registered users</div></div>
    <div class="stat-card">
        <div class="stat-number">
            <?php if ($avg_minutes === null): ?>-
            <?php elseif ($avg_minutes < 2880): ?><?= e(number_format($avg_minutes / 60, 1)) ?> h
            <?php else: ?><?= e(number_format($avg_minutes / 1440, 1)) ?> d<?php endif; ?>
        </div>
        <div class="stat-label">
            Average claim resolution time
            <?php if ($avg_minutes !== null): ?>(<?= e(number_format($avg_minutes / 60, 1)) ?> hours / <?= e(number_format($avg_minutes / 1440, 1)) ?> days)<?php endif; ?>
        </div>
    </div>
</div>

<div class="form-row" style="align-items:start;">
    <div>
        <h2>Top locations for lost items</h2>
        <?php if (empty($top_locations)): ?>
            <div class="empty-state">No lost items reported yet.</div>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Location</th><th>Zone</th><th>Lost items</th></tr></thead>
                <tbody>
                <?php foreach ($top_locations as $row): ?>
                    <tr><td><?= e($row['location_name']) ?></td><td><?= e($row['zone']) ?></td><td><?= (int)$row['lost_total'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
    <div>
        <h2>Items by status</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Status</th><th>Items</th></tr></thead>
            <tbody>
            <?php foreach ($status_rows as $row): ?>
                <tr><td><?= status_badge($row['status']) ?></td><td><?= (int)$row['total'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="muted small" style="margin-top:8px;">Recovery rate (recovered &divide; found reports): <?= (int)$recovery_rate ?>%</p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

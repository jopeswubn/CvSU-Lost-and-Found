<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();


$stats = $conn->query("
    SELECT COUNT(*) AS total_items,
           COALESCE(SUM(report_type = 'lost'), 0)  AS lost_count,
           COALESCE(SUM(report_type = 'found'), 0) AS found_count,
           COALESCE(SUM(status IN ('claimed','returned')), 0) AS recovered_count
    FROM items")->fetch_assoc();


$pending_claims = (int)$conn->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'")->fetch_row()[0];
$total_users    = (int)$conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];


$avg_minutes = $conn->query("
    SELECT AVG(TIMESTAMPDIFF(MINUTE, submitted_at, resolved_at))
    FROM claims WHERE resolved_at IS NOT NULL")->fetch_row()[0];
if ($avg_minutes === null) {
    $avg_text = '—';
} else {
    $avg_text = number_format($avg_minutes / 60, 1) . ' hrs (' . number_format($avg_minutes / 1440, 1) . ' days)';
}

$total     = (int)$stats['total_items'];
$recovered = (int)$stats['recovered_count'];
$recovery_rate = $total > 0 ? round($recovered / $total * 100, 1) : 0;


$top_locations = $conn->query("
    SELECT l.location_name, l.zone, COUNT(*) AS lost_total
    FROM items i JOIN locations l ON l.location_id = i.location_id
    WHERE i.report_type = 'lost'
    GROUP BY l.location_id, l.location_name, l.zone
    ORDER BY lost_total DESC, l.location_name ASC
    LIMIT 5")->fetch_all(MYSQLI_ASSOC);


$by_status = ['open' => 0, 'claim_pending' => 0, 'claimed' => 0, 'returned' => 0, 'unclaimed' => 0];
$res = $conn->query("SELECT status, COUNT(*) AS n FROM items GROUP BY status");
while ($row = $res->fetch_assoc()) {
    $by_status[$row['status']] = (int)$row['n'];
}

$page_title = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
render_admin_nav('dashboard');
?>
<h1>Admin Dashboard</h1>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-label">Lost reports</span><span class="stat-value"><?= (int)$stats['lost_count'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Found reports</span><span class="stat-value"><?= (int)$stats['found_count'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Recovered items</span><span class="stat-value"><?= $recovered ?></span>
        <span class="stat-note">Recovery rate: <?= e($recovery_rate) ?>%</span></div>
    <div class="stat-card"><span class="stat-label">Pending claims</span><span class="stat-value"><?= $pending_claims ?></span></div>
    <div class="stat-card"><span class="stat-label">Registered users</span><span class="stat-value"><?= $total_users ?></span></div>
    <div class="stat-card"><span class="stat-label">Avg. claim resolution</span><span class="stat-value stat-small"><?= e($avg_text) ?></span></div>
</div>

<div class="two-col">
    <section>
        <h2>Top locations for lost items</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Location</th><th>Zone</th><th>Lost items</th></tr></thead>
            <tbody>
            <?php if (!$top_locations): ?>
                <tr><td colspan="4">No lost reports yet.</td></tr>
            <?php else: foreach ($top_locations as $i => $loc): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($loc['location_name']) ?></td>
                    <td><?= e($loc['zone']) ?></td>
                    <td><?= (int)$loc['lost_total'] ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </section>

    <section>
        <h2>Items by status</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Status</th><th>Count</th></tr></thead>
            <tbody>
            <?php foreach ($by_status as $status => $n): ?>
                <tr><td><?= status_badge($status) ?></td><td><?= $n ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

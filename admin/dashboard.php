<?php

require_once __DIR__ . '/../includes/authCheck.php';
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
    SELECT l.location_name, COUNT(*) AS lost_total
    FROM items i JOIN locations l ON l.location_id = i.location_id
    WHERE i.report_type = 'lost'
    GROUP BY l.location_id, l.location_name
    ORDER BY lost_total DESC, l.location_name ASC
    LIMIT 5")->fetch_all(MYSQLI_ASSOC);


$by_status = ['open' => 0, 'claim_pending' => 0, 'claimed' => 0, 'returned' => 0, 'unclaimed' => 0];
$res = $conn->query("SELECT status, COUNT(*) AS n FROM items GROUP BY status");
while ($row = $res->fetch_assoc()) {
    $by_status[$row['status']] = (int)$row['n'];
}

$page_title = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1>Admin Dashboard</h1>
<hr class="admin-divider">

<section class="dashboard-summary" aria-labelledby="summary-heading">
    <h2 id="summary-heading">Summary Report</h2>
    <div class="stat-grid">
        <div class="stat-card"><span class="stat-label">Lost reports</span><span class="stat-value"><?= (int)$stats['lost_count'] ?></span></div>
        <div class="stat-card"><span class="stat-label">Found reports</span><span class="stat-value"><?= (int)$stats['found_count'] ?></span></div>
        <div class="stat-card"><span class="stat-label">Recovered items</span><span class="stat-value"><?= $recovered ?></span>
            <span class="stat-note">Recovery rate: <?= e($recovery_rate) ?>%</span></div>
        <div class="stat-card"><span class="stat-label">Pending claims</span><span class="stat-value"><?= $pending_claims ?></span></div>
        <div class="stat-card"><span class="stat-label">Registered users</span><span class="stat-value"><?= $total_users ?></span></div>
        <div class="stat-card"><span class="stat-label">Avg. claim resolution</span><span class="stat-value stat-small"><?= e($avg_text) ?></span></div>
    </div>
</section>

<section class="dashboard-reports" aria-label="Website reports">
    <section class="dashboard-report-card">
        <h2>Top locations for lost items</h2>
        <div class="horizontal-chart" role="list">
            <?php $max_lost = max(array_merge([1], array_map(function ($location) { return (int)$location['lost_total']; }, $top_locations))); ?>
            <?php if (!$top_locations): ?>
                <p class="empty-state">No lost reports yet.</p>
            <?php else: foreach ($top_locations as $location): ?>
                <?php $bar_width = (int)round((int)$location['lost_total'] / $max_lost * 100); ?>
                <div class="chart-row" role="listitem">
                    <span class="chart-label"><?= e($location['location_name']) ?></span>
                    <div class="chart-track" aria-label="<?= (int)$location['lost_total'] ?> lost items">
                        <span class="chart-bar" style="width: <?= $bar_width ?>%"></span>
                    </div>
                    <strong class="chart-value"><?= (int)$location['lost_total'] ?></strong>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </section>

    <section class="dashboard-report-card">
        <h2>Items by status</h2>
        <div class="horizontal-chart" role="list">
            <?php $max_status = max(array_merge([1], array_values($by_status))); ?>
            <?php foreach ($by_status as $status => $count): ?>
                <?php $bar_width = (int)round($count / $max_status * 100); ?>
                <div class="chart-row" role="listitem">
                    <span class="chart-label"><?= e(ucfirst(str_replace('_', ' ', $status))) ?></span>
                    <div class="chart-track" aria-label="<?= $count ?> items">
                        <span class="chart-bar status-<?= e($status) ?>" style="width: <?= $bar_width ?>%"></span>
                    </div>
                    <strong class="chart-value"><?= $count ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>

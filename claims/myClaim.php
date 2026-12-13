<?php
// claims/my_claims.php - the claimant's claim history
require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$uid = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT c.claim_id, c.claim_status, c.proof_description, c.admin_remarks,
        c.submitted_at, c.resolved_at, i.item_id, i.item_name
    FROM claims c
    JOIN items i ON i.item_id = c.item_id
    WHERE c.claimant_id = ?
    ORDER BY c.submitted_at DESC, c.claim_id DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function claim_badge(string $s): string {
    $labels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    $label  = $labels[$s] ?? ucfirst($s);
    return '<span class="badge claim-' . e($s) . '">' . e($label) . '</span>';
}

$page_title = 'My claims';
require_once __DIR__ . '/../includes/header.php';
?>

<h1>My claims</h1>

<?php if (empty($claims)): ?>
    <div class="empty-state">You have not submitted any claims yet. <a href="<?= BASE_URL ?>/items/search.php?type=found">Browse found items</a>.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Item</th><th>Status</th><th>My proof</th><th>Admin remarks</th><th>Submitted</th><th>Resolved</th></tr>
            </thead>
            <tbody>
            <?php foreach ($claims as $c): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$c['item_id'] ?>"><?= e($c['item_name']) ?></a></td>
                    <td><?= claim_badge($c['claim_status']) ?></td>
                    <td><?= nl2br(e($c['proof_description'])) ?></td>
                    <td><?= $c['admin_remarks'] !== null && $c['admin_remarks'] !== '' ? nl2br(e($c['admin_remarks'])) : '&mdash;' ?></td>
                    <td><?= e(format_dt($c['submitted_at'])) ?></td>
                    <td><?= $c['resolved_at'] ? e(format_dt($c['resolved_at'])) : '&mdash;' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

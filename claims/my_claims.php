<?php
// claims/my_claims.php - status of the claims I submitted

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT cl.*, i.item_name, i.status AS item_status
    FROM claims cl
    JOIN items i ON i.item_id = cl.item_id
    WHERE cl.claimant_id = ?
    ORDER BY cl.submitted_at DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'My Claims';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>My claims</h1>

<?php if (empty($claims)): ?>
    <div class="empty-state">
        <p>You have not submitted any claims yet.</p>
        <a class="btn" href="<?= BASE_URL ?>/items/search.php?type=found">Browse found items</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Item</th><th>Claim status</th><th>My proof</th><th>Admin remarks</th><th>Submitted</th><th>Resolved</th></tr>
            </thead>
            <tbody>
            <?php foreach ($claims as $claim): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$claim['item_id'] ?>"><?= e($claim['item_name']) ?></a></td>
                    <td><?= status_badge($claim['claim_status']) ?></td>
                    <td><?= e(mb_strimwidth($claim['proof_description'], 0, 120, '...')) ?></td>
                    <td><?= $claim['admin_remarks'] ? e($claim['admin_remarks']) : '<span class="muted">-</span>' ?></td>
                    <td><?= e(format_dt($claim['submitted_at'])) ?></td>
                    <td><?= e(format_dt($claim['resolved_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

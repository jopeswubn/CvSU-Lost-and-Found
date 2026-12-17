<?php
// Show and update the status of claims submitted by the current user.

require_once __DIR__ . '/../includes/authCheck.php';
require_once __DIR__ . '/../includes/reportHelpers.php';
require_login();

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare("SELECT c.item_id, i.user_id AS finder_id, i.item_name
            FROM claims c
            JOIN items i ON i.item_id = c.item_id
            WHERE c.claim_id = ? AND c.claimant_id = ?
              AND c.claim_status = 'approved' AND i.status = 'claim_pending'
            FOR UPDATE");
        $stmt->bind_param('ii', $claim_id, $user_id);
        $stmt->execute();
        $claim = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$claim) throw new RuntimeException('This approved claim cannot be confirmed.');

        $stmt = $conn->prepare("UPDATE items SET status = 'claimed' WHERE item_id = ? AND status = 'claim_pending'");
        $stmt->bind_param('i', $claim['item_id']);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('The item status changed before confirmation.');
        $stmt->close();

        $claimed_lost_items = [];
        foreach (rpt_find_item_matches($conn, (int)$claim['item_id']) as $match) {
            $lost_item_id = (int)$match['item_id'];
            if ((int)$match['user_id'] !== $user_id
                || !rpt_has_finder_confirmation($conn, (int)$claim['item_id'], $lost_item_id, $user_id)) {
                continue;
            }

            $stmt = $conn->prepare("UPDATE items SET status = 'claimed'
                                     WHERE item_id = ? AND user_id = ? AND report_type = 'lost'
                                       AND status <> 'claimed'");
            $stmt->bind_param('ii', $lost_item_id, $user_id);
            $stmt->execute();
            if ($stmt->affected_rows === 1) $claimed_lost_items[] = $lost_item_id;
            $stmt->close();
        }

        add_notification($conn, (int)$claim['finder_id'], $claim_id,
            'The claimant confirmed receiving "' . $claim['item_name'] . '".');
        $log_details = 'Confirmed receipt for claim #' . $claim_id . '.';
        if ($claimed_lost_items) {
            $log_details .= ' Matching lost reports #' . implode(', #', $claimed_lost_items) . ' were marked claimed.';
        }
        log_action($conn, $user_id, 'claim_received', $log_details);
        $conn->commit();
        $message = 'Receipt confirmed. The item is now marked as claimed.';
        if ($claimed_lost_items) $message .= ' Your matching lost report(s) were also marked as claimed.';
        set_flash('success', $message);
    } catch (Throwable $ex) {
        $conn->rollback();
        error_log('claims/my_claims confirmation: ' . $ex->getMessage());
        set_flash('error', 'Receipt could not be confirmed. Refresh and try again.');
    }
    redirect('claims/myClaims.php');
}

$stmt = $conn->prepare("SELECT cl.*, i.item_name, i.photo_path, i.status AS item_status, i.claim_verification,
        u.full_name AS verifier_name
    FROM claims cl
    JOIN items i ON i.item_id = cl.item_id
    LEFT JOIN users u ON u.user_id = cl.reviewed_by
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
                <tr><th>Item</th><th>Claim status</th><th>My proof</th><th>Review notes</th><th>Submitted</th><th>Resolved</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($claims as $claim): ?>
                <tr>
                    <td><img class="table-thumb zoomable-image" src="<?= e(photo_url($claim['photo_path'])) ?>" alt="<?= e($claim['item_name']) ?>"><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$claim['item_id'] ?>"><?= e($claim['item_name']) ?></a></td>
                    <td><?= status_badge($claim['claim_status']) ?></td>
                    <td><?= e(mb_strimwidth($claim['proof_description'], 0, 120, '...')) ?><?php if ($claim['proof_photo']): ?><br><img class="table-thumb zoomable-image" src="<?= e(photo_url($claim['proof_photo'])) ?>" alt="Ownership proof"><?php endif; ?></td>
                    <td>
                        <?= $claim['admin_remarks'] ? e($claim['admin_remarks']) : '<span class="muted">-</span>' ?>
                        <?php if ($claim['verifier_name']): ?><div class="muted">Reviewed by <?= e($claim['verifier_name']) ?></div><?php endif; ?>
                    </td>
                    <td><?= e(format_dt($claim['submitted_at'])) ?></td>
                    <td><?= e(format_dt($claim['resolved_at'])) ?></td>
                    <td>
                        <?php if ($claim['claim_status'] === 'approved' && $claim['item_status'] === 'claim_pending'): ?>
                            <form method="post" onsubmit="return confirm('Confirm that you received this item?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="claim_id" value="<?= (int)$claim['claim_id'] ?>">
                                <button type="submit">Confirm received</button>
                            </form>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

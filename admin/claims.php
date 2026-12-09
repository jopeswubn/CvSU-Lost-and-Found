<?php
// admin/claims.php - review claims: approve or reject with remarks

require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_id = (int)$_SESSION['user_id'];

// ---- Handle approve / reject (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks  = trim($_POST['admin_remarks'] ?? '');
    $remarks_db = ($remarks !== '') ? $remarks : null;

    if (!in_array($decision, ['approve', 'reject'], true)) {
        set_flash('error', 'Invalid action.');
    } elseif ($decision === 'reject' && $remarks === '') {
        set_flash('error', 'Please write admin remarks explaining why the claim was rejected.');
    } elseif (mb_strlen($remarks) > 1000) {
        set_flash('error', 'Remarks must be 1000 characters or fewer.');
    } else {
        try {
            $conn->begin_transaction();

            // Lock this pending claim
            $stmt = $conn->prepare("SELECT cl.claim_id, cl.item_id, cl.claimant_id, i.item_name
                FROM claims cl JOIN items i ON i.item_id = cl.item_id
                WHERE cl.claim_id = ? AND cl.claim_status = 'pending' FOR UPDATE");
            $stmt->bind_param('i', $claim_id);
            $stmt->execute();
            $claim = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$claim) {
                throw new RuntimeException('Claim not found or already reviewed.');
            }
            $item_id     = (int)$claim['item_id'];
            $claimant_id = (int)$claim['claimant_id'];
            $remark_text = $remarks !== '' ? ' Remarks: ' . $remarks : '';

            if ($decision === 'approve') {
                $stmt = $conn->prepare("UPDATE claims SET claim_status = 'approved', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
                $stmt->bind_param('isi', $admin_id, $remarks_db, $claim_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("UPDATE items SET status = 'claimed' WHERE item_id = ?");
                $stmt->bind_param('i', $item_id);
                $stmt->execute();
                $stmt->close();

                // Reject every other pending claim on the same item
                $stmt = $conn->prepare("SELECT claim_id, claimant_id FROM claims WHERE item_id = ? AND claim_status = 'pending' AND claim_id <> ?");
                $stmt->bind_param('ii', $item_id, $claim_id);
                $stmt->execute();
                $others = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                $auto_remark = 'Another claim for this item was approved.';
                foreach ($others as $other) {
                    $other_id = (int)$other['claim_id'];
                    $stmt = $conn->prepare("UPDATE claims SET claim_status = 'rejected', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
                    $stmt->bind_param('isi', $admin_id, $auto_remark, $other_id);
                    $stmt->execute();
                    $stmt->close();
                    add_notification($conn, (int)$other['claimant_id'], $other_id,
                        'Your claim for "' . $claim['item_name'] . '" was rejected. Remarks: ' . $auto_remark);
                }

                add_notification($conn, $claimant_id, $claim_id,
                    'Your claim for "' . $claim['item_name'] . '" was approved.' . $remark_text);
                log_action($conn, $admin_id, 'claim_approved',
                    'Claim #' . $claim_id . ' approved for item #' . $item_id . ' (' . $claim['item_name'] . '). Other pending claims rejected: ' . count($others) . '.');
                $message = 'Claim approved. The item is now marked as claimed.';
            } else {
                $stmt = $conn->prepare("UPDATE claims SET claim_status = 'rejected', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
                $stmt->bind_param('isi', $admin_id, $remarks_db, $claim_id);
                $stmt->execute();
                $stmt->close();

                // If nobody else is waiting, the item becomes open again
                $stmt = $conn->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND claim_status = 'pending'");
                $stmt->bind_param('i', $item_id);
                $stmt->execute();
                $stmt->bind_result($still_pending);
                $stmt->fetch();
                $stmt->close();
                if ((int)$still_pending === 0) {
                    $stmt = $conn->prepare("UPDATE items SET status = 'open' WHERE item_id = ? AND status = 'claim_pending'");
                    $stmt->bind_param('i', $item_id);
                    $stmt->execute();
                    $stmt->close();
                }

                add_notification($conn, $claimant_id, $claim_id,
                    'Your claim for "' . $claim['item_name'] . '" was rejected.' . $remark_text);
                log_action($conn, $admin_id, 'claim_rejected',
                    'Claim #' . $claim_id . ' rejected for item #' . $item_id . ' (' . $claim['item_name'] . ').');
                $message = 'Claim rejected and the claimant was notified.';
            }

            $conn->commit();
            set_flash('success', $message);
        } catch (Throwable $ex) {
            $conn->rollback();
            set_flash('error', 'The claim could not be updated: ' . $ex->getMessage());
        }
    }
    redirect('admin/claims.php?status=' . urlencode($_GET['status'] ?? 'pending')); // PRG
}

// ---- List claims ----
$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
    $status = 'pending';
}

$sql = "SELECT cl.*, i.item_name, i.description AS item_description, i.identifying_marks, i.storage_status,
               claimant.full_name AS claimant_name, claimant.email AS claimant_email,
               reviewer.full_name AS reviewer_name
        FROM claims cl
        JOIN items i ON i.item_id = cl.item_id
        JOIN users claimant ON claimant.user_id = cl.claimant_id
        LEFT JOIN users reviewer ON reviewer.user_id = cl.reviewed_by";
if ($status === 'all') {
    $stmt = $conn->prepare($sql . ' ORDER BY cl.submitted_at DESC');
} else {
    $stmt = $conn->prepare($sql . ' WHERE cl.claim_status = ? ORDER BY cl.submitted_at ASC');
    $stmt->bind_param('s', $status);
}
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Review Claims';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('claims');
?>
<div class="section-head">
    <h1>Claims</h1>
    <div class="btn-group">
        <?php foreach (['pending', 'approved', 'rejected', 'all'] as $s): ?>
            <a class="btn btn-small <?= $s === $status ? '' : 'btn-outline' ?>" href="?status=<?= e($s) ?>"><?= e(ucfirst($s)) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($claims)): ?>
    <div class="empty-state">No <?= $status === 'all' ? '' : e($status) . ' ' ?>claims found.</div>
<?php endif; ?>

<?php foreach ($claims as $claim): ?>
    <div class="card">
        <div class="section-head" style="margin-bottom:6px;">
            <h3 style="margin:0;">
                Claim #<?= (int)$claim['claim_id'] ?> on
                <a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$claim['item_id'] ?>"><?= e($claim['item_name']) ?></a>
            </h3>
            <?= status_badge($claim['claim_status']) ?>
        </div>
        <p class="muted small">
            Claimant: <strong><?= e($claim['claimant_name']) ?></strong> (<?= e($claim['claimant_email']) ?>) &middot;
            Submitted <?= e(format_dt($claim['submitted_at'])) ?>
        </p>

        <strong>Claimant's proof</strong>
        <div class="claim-box"><?= e($claim['proof_description']) ?></div>

        <strong>Finder's private identifying marks</strong>
        <div class="claim-box"><?= $claim['identifying_marks'] ? e($claim['identifying_marks']) : 'None recorded.' ?></div>
        <p class="muted small">Item is kept: <?= e($claim['storage_status'] ?? 'unknown') ?></p>

        <?php if ($claim['claim_status'] === 'pending'): ?>
            <form method="post" action="?status=<?= e($status) ?>" data-confirm="Submit this decision?">
                <input type="hidden" name="claim_id" value="<?= (int)$claim['claim_id'] ?>">
                <div class="form-group">
                    <label for="remarks_<?= (int)$claim['claim_id'] ?>">Admin remarks (required when rejecting)</label>
                    <textarea id="remarks_<?= (int)$claim['claim_id'] ?>" name="admin_remarks" maxlength="1000" style="min-height:70px;"></textarea>
                </div>
                <div class="btn-group">
                    <button type="submit" name="decision" value="approve" class="btn btn-success">Approve</button>
                    <button type="submit" name="decision" value="reject" class="btn btn-danger">Reject</button>
                </div>
            </form>
        <?php else: ?>
            <p><strong>Remarks:</strong> <?= $claim['admin_remarks'] ? e($claim['admin_remarks']) : '<span class="muted">none</span>' ?></p>
            <p class="muted small">Reviewed by <?= e($claim['reviewer_name'] ?? 'unknown') ?> on <?= e(format_dt($claim['resolved_at'])) ?></p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

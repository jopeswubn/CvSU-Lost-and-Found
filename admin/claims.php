<?php
// admin/claims.php - review queue: approve / reject claims
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_id = (int)$_SESSION['user_id'];
$tabs     = ['pending', 'approved', 'rejected', 'all'];
$filter   = $_GET['status'] ?? 'pending';
if (!in_array($filter, $tabs, true)) $filter = 'pending';

// ---- POST: decision ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks  = trim($_POST['admin_remarks'] ?? '');
    $back     = '/admin/claims.php?status=' . $filter;

    if (!in_array($decision, ['approve', 'reject'], true)) {
        set_flash('error', 'Invalid decision.');
        redirect($back);
    }
    if ($decision === 'reject' && $remarks === '') {
        set_flash('error', 'Please write remarks when rejecting a claim.');
        redirect($back);
    }
    if (mb_strlen($remarks) > 1000) {
        set_flash('error', 'Remarks must be 1000 characters or fewer.');
        redirect($back);
    }
    $remarks_db = ($remarks === '') ? null : $remarks;

    try {
        $conn->begin_transaction();

        // Lock the claim; only still-pending claims are accepted
        $stmt = $conn->prepare("SELECT c.claim_id, c.item_id, c.claimant_id, i.item_name,
                    i.claim_verification, i.user_id AS finder_id
            FROM claims c JOIN items i ON i.item_id = c.item_id
            WHERE c.claim_id = ? AND c.claim_status = 'pending' AND i.claim_verification = 'admin' FOR UPDATE");
        $stmt->bind_param('i', $claim_id);
        $stmt->execute();
        $claim = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$claim) {
            $conn->rollback();
            set_flash('error', 'This claim was already reviewed (or does not exist).');
            redirect($back);
        }

        $item_id  = (int)$claim['item_id'];
        $claimant = (int)$claim['claimant_id'];
        $name     = $claim['item_name'];
        $suffix   = $remarks_db !== null ? " Remarks: {$remarks_db}" : '';

        if ($decision === 'approve') {
            $stmt = $conn->prepare("UPDATE claims SET claim_status = 'approved', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
            $stmt->bind_param('isi', $admin_id, $remarks_db, $claim_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE items SET status = 'claim_pending' WHERE item_id = ?");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $stmt->close();

            // Auto-reject every other pending claim on this item
            $stmt = $conn->prepare("SELECT claim_id, claimant_id FROM claims WHERE item_id = ? AND claim_status = 'pending' AND claim_id <> ? FOR UPDATE");
            $stmt->bind_param('ii', $item_id, $claim_id);
            $stmt->execute();
            $others = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $auto = 'Another claim for this item was approved.';
            $upd  = $conn->prepare("UPDATE claims SET claim_status = 'rejected', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
            foreach ($others as $o) {
                $oid = (int)$o['claim_id'];
                $upd->bind_param('isi', $admin_id, $auto, $oid);
                $upd->execute();
                add_notification($conn, (int)$o['claimant_id'], $oid, "Your claim for '{$name}' was rejected. Remarks: {$auto}");
            }
            $upd->close();

            add_notification($conn, $claimant, $claim_id, "Your claim for '{$name}' was approved." . $suffix);
            log_action($conn, $admin_id, 'claim_approved', "claim #{$claim_id} on item #{$item_id}");
            $msg = 'Claim approved.' . (count($others) ? ' ' . count($others) . ' competing claim(s) were auto-rejected.' : '');
        } else {
            $stmt = $conn->prepare("UPDATE claims SET claim_status = 'rejected', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
            $stmt->bind_param('isi', $admin_id, $remarks_db, $claim_id);
            $stmt->execute();
            $stmt->close();

            // Reopen the item if no pending claims remain
            $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM claims WHERE item_id = ? AND claim_status IN ('pending', 'approved')");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $left = (int)$stmt->get_result()->fetch_assoc()['n'];
            $stmt->close();

            if ($left === 0) {
                $stmt = $conn->prepare("UPDATE items SET status = 'open' WHERE item_id = ? AND status = 'claim_pending'");
                $stmt->bind_param('i', $item_id);
                $stmt->execute();
                $stmt->close();
            }

            add_notification($conn, $claimant, $claim_id, "Your claim for '{$name}' was rejected." . $suffix);
            log_action($conn, $admin_id, 'claim_rejected', "claim #{$claim_id} on item #{$item_id}");
            $msg = 'Claim rejected.';
        }

        $conn->commit();
        set_flash('success', $msg);
    } catch (Throwable $ex) {
        $conn->rollback();
        error_log('admin/claims: ' . $ex->getMessage());
        set_flash('error', 'Could not save the decision. Nothing was changed.');
    }
    redirect($back);
}

// ---- GET: list claims ----
$sql = "SELECT c.*, i.item_name, i.identifying_marks, i.status AS item_status,
            cu.full_name AS claimant_name, cu.email AS claimant_email,
            fu.full_name AS finder_name, ru.full_name AS reviewer_name
        FROM claims c
        JOIN items i  ON i.item_id = c.item_id
        JOIN users cu ON cu.user_id = c.claimant_id
        JOIN users fu ON fu.user_id = i.user_id
        LEFT JOIN users ru ON ru.user_id = c.reviewed_by";
if ($filter !== 'all') {
    $sql .= " WHERE c.claim_status = ?";
    if ($filter === 'pending') $sql .= " AND i.claim_verification = 'admin'";
    $sql .= " ORDER BY c.submitted_at DESC, c.claim_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $filter);
} else {
    $sql .= " ORDER BY c.submitted_at DESC, c.claim_id DESC";
    $stmt = $conn->prepare($sql);
}
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Review claims';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('claims');
?>

<h1>Claims</h1>

<div class="btn-group" style="margin-bottom:16px;">
    <?php foreach ($tabs as $t): ?>
        <a class="btn <?= $t === $filter ? '' : 'btn-outline' ?>" href="?status=<?= e($t) ?>"><?= e(ucfirst($t)) ?></a>
    <?php endforeach; ?>
</div>

<?php if (empty($claims)): ?>
    <div class="empty-state">No <?= $filter === 'all' ? '' : e($filter) . ' ' ?>claims.</div>
<?php endif; ?>

<?php foreach ($claims as $c): ?>
    <div class="card claim-card" style="margin-bottom:16px;">
        <h3>
            <a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$c['item_id'] ?>"><?= e($c['item_name']) ?></a>
            <span class="badge claim-<?= e($c['claim_status']) ?>"><?= e(ucfirst($c['claim_status'])) ?></span>
        </h3>
        <p class="muted">
            Claimant: <strong><?= e($c['claimant_name']) ?></strong> (<?= e($c['claimant_email']) ?>)
            &middot; Finder: <strong><?= e($c['finder_name']) ?></strong>
            &middot; Submitted <?= e(format_dt($c['submitted_at'])) ?>
        </p>

        <div class="claim-compare" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
            <div>
                <h4>Claimant's proof</h4>
                <p><?= nl2br(e($c['proof_description'])) ?></p>
            </div>
            <div>
                <h4>Finder's private marks</h4>
                <p><?= $c['identifying_marks'] ? nl2br(e($c['identifying_marks'])) : '<em>None recorded</em>' ?></p>
            </div>
        </div>

        <?php if ($c['claim_status'] === 'pending'): ?>
            <form method="post" action="?status=<?= e($filter) ?>" style="margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="claim_id" value="<?= (int)$c['claim_id'] ?>">
                <div class="form-group">
                    <label for="rem<?= (int)$c['claim_id'] ?>">Remarks (required to reject, max 1000 characters)</label>
                    <textarea id="rem<?= (int)$c['claim_id'] ?>" name="admin_remarks" rows="2" maxlength="1000" placeholder="Add notes or explain why the claim is rejected."></textarea>
                </div>
                <div class="btn-group">
                    <button type="submit" name="decision" value="approve" class="btn btn-success" data-confirm="Approve this claim? Other pending claims for this item will be rejected.">Approve</button>
                    <button type="submit" name="decision" value="reject" class="btn btn-danger" data-confirm="Reject this claim?">Reject</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted" style="margin-top:12px;">
                Reviewed by <?= e($c['reviewer_name'] ?? 'unknown') ?>
                <?= $c['resolved_at'] ? 'on ' . e(format_dt($c['resolved_at'])) : '' ?>
                <?= $c['admin_remarks'] ? '&mdash; ' . e($c['admin_remarks']) : '' ?>
            </p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

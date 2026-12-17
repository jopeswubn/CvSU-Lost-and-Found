
<?php

require_once __DIR__ . '/../includes/authCheck.php';
require_admin();
 
$admin_id = (int)$_SESSION['user_id'];
$tabs = ['pending', 'approved', 'rejected', 'all'];
$tab  = in_array($_GET['status'] ?? '', $tabs, true) ? $_GET['status'] : 'pending';
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks  = trim($_POST['admin_remarks'] ?? '');
    $back     = 'admin/claims.php?status=' . urlencode($_POST['tab'] ?? 'pending');
 
    if (!in_array($decision, ['approve', 'reject'], true)) {
        set_flash('error', 'Invalid decision.');
        redirect($back);
    }
    if ($decision === 'reject' && $remarks === '') {
        set_flash('error', 'Remarks are required when rejecting a claim.');
        redirect($back);
    }
    if (mb_strlen($remarks) > 1000) {
        set_flash('error', 'Remarks must be 1000 characters or fewer.');
        redirect($back);
    }
 
    try {
        $conn->begin_transaction();
 
      
        $stmt = $conn->prepare("SELECT c.claim_id, c.item_id, c.claimant_id, i.item_name
                                FROM claims c JOIN items i ON i.item_id = c.item_id
                                WHERE c.claim_id = ? AND c.claim_status = 'pending' FOR UPDATE");
        $stmt->bind_param('i', $claim_id);
        $stmt->execute();
        $claim = $stmt->get_result()->fetch_assoc();
        $stmt->close();
 
        if (!$claim) {
            $conn->rollback();
            set_flash('error', 'This claim was already reviewed or does not exist.');
            redirect($back);
        }
 
        $item_id  = (int)$claim['item_id'];
        $name     = $claim['item_name'];
        $new_stat = ($decision === 'approve') ? 'approved' : 'rejected';
 
        $stmt = $conn->prepare("UPDATE claims SET claim_status = ?, reviewed_by = ?, admin_remarks = ?, resolved_at = NOW()
                                WHERE claim_id = ?");
        $stmt->bind_param('sisi', $new_stat, $admin_id, $remarks, $claim_id);
        $stmt->execute();
        $stmt->close();
 
        if ($decision === 'approve') {
            $stmt = $conn->prepare("UPDATE items SET status = 'claim_pending' WHERE item_id = ?");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $stmt->close();
 
          
            $auto = 'Another claim for this item was approved.';
            $stmt = $conn->prepare("SELECT claim_id, claimant_id FROM claims
                                    WHERE item_id = ? AND claim_status = 'pending' AND claim_id <> ? FOR UPDATE");
            $stmt->bind_param('ii', $item_id, $claim_id);
            $stmt->execute();
            $others = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
 
            $upd = $conn->prepare("UPDATE claims SET claim_status = 'rejected', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW()
                                   WHERE claim_id = ?");
            foreach ($others as $o) {
                $oid = (int)$o['claim_id'];
                $upd->bind_param('isi', $admin_id, $auto, $oid);
                $upd->execute();
                add_notification($conn, (int)$o['claimant_id'], $oid,
                    "Your claim for '$name' was rejected. Remarks: $auto");
            }
            $upd->close();
 
            $msg = "Your claim for '$name' was approved." . ($remarks !== '' ? " Remarks: $remarks" : '');
            add_notification($conn, (int)$claim['claimant_id'], $claim_id, $msg);
            log_action($conn, $admin_id, 'claim_approved', "Claim #$claim_id on item #$item_id approved; " . count($others) . ' other claim(s) auto-rejected');
            $flash = 'Claim approved.' . ($others ? ' Competing claims were rejected automatically.' : '');
        } else {
            // Reopen the item only if no other claim is still waiting
            $stmt = $conn->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND claim_status = 'pending'");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $left = (int)$stmt->get_result()->fetch_row()[0];
            $stmt->close();
 
            if ($left === 0) {
                $stmt = $conn->prepare("UPDATE items SET status = 'open' WHERE item_id = ? AND status = 'claim_pending'");
                $stmt->bind_param('i', $item_id);
                $stmt->execute();
                $stmt->close();
            }
            add_notification($conn, (int)$claim['claimant_id'], $claim_id,
                "Your claim for '$name' was rejected. Remarks: $remarks");
            log_action($conn, $admin_id, 'claim_rejected', "Claim #$claim_id on item #$item_id rejected");
            $flash = 'Claim rejected.';
        }
 
        $conn->commit();
        set_flash('success', $flash);
    } catch (Throwable $ex) {
        $conn->rollback();
        set_flash('error', 'Something went wrong. Nothing was changed.');
    }
    redirect($back);
}
 

$sql = "SELECT c.claim_id, c.item_id, c.proof_description, c.proof_photo, c.proof_photo_description, c.claim_status, c.admin_remarks,
               c.submitted_at, c.resolved_at,
               i.item_name, i.identifying_marks, i.photo_path,
               cu.full_name AS claimant_name, cu.email AS claimant_email,
               fu.full_name AS finder_name,
               ru.full_name AS reviewer_name
        FROM claims c
        JOIN items i  ON i.item_id = c.item_id
        JOIN users cu ON cu.user_id = c.claimant_id
        JOIN users fu ON fu.user_id = i.user_id
        LEFT JOIN users ru ON ru.user_id = c.reviewed_by";
if ($tab !== 'all') { $sql .= " WHERE c.claim_status = ?"; }
$sql .= " ORDER BY c.submitted_at DESC, c.claim_id DESC";
$stmt = $conn->prepare($sql);
if ($tab !== 'all') { $stmt->bind_param('s', $tab); }
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
// Keep competing claims together so reviewers can compare them for the same item.
$claims_by_item = [];
foreach ($claims as $claim) {
    $claims_by_item[$claim['item_id']]['item_name'] = $claim['item_name'];
    $claims_by_item[$claim['item_id']]['photo_path'] = $claim['photo_path'];
    $claims_by_item[$claim['item_id']]['claims'][] = $claim;
}
 
$page_title = 'Review Claims';
include __DIR__ . '/../includes/header.php';
?>
<h1>Claims</h1>
 
<div class="claims-status-box" aria-label="Filter claims by status">
    <?php foreach ($tabs as $t): ?>
        <a class="claims-status-option<?= $t === $tab ? ' active' : '' ?>" href="?status=<?= e($t) ?>"<?= $t === $tab ? ' aria-current="page"' : '' ?>><?= ucfirst($t) ?></a>
    <?php endforeach; ?>
</div>
 
<?php if (!$claims): ?>
    <div class="empty-state"><p>No <?= e($tab === 'all' ? '' : $tab) ?> claims.</p></div>
<?php endif; ?>
 
<?php foreach ($claims_by_item as $item_id => $item_group): ?>
<section class="claim-group-card">
    <header class="claim-group-heading">
        <img class="table-thumb zoomable-image" src="<?= e(photo_url($item_group['photo_path'])) ?>" alt="<?= e($item_group['item_name']) ?>">
        <div>
            <h2><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item_id ?>"><?= e($item_group['item_name']) ?></a></h2>
            <span class="muted"><?= count($item_group['claims']) ?> claim(s) for this item</span>
        </div>
    </header>
    <div class="claim-list-scroll">
    <?php foreach ($item_group['claims'] as $c): ?>
        <article class="claim-entry">
            <div class="claim-head">
                <strong>Claim #<?= (int)$c['claim_id'] ?> &mdash; <?= e($c['claimant_name']) ?></strong>
                <?= status_badge($c['claim_status']) ?>
            </div>
            <p class="muted"><?= e($c['claimant_email']) ?> &middot; Finder: <?= e($c['finder_name']) ?> &middot; Submitted: <?= e(format_dt($c['submitted_at'])) ?></p>
            <div class="claim-compare">
                <section>
                    <h3>Claimant's proof</h3>
                    <p><?= nl2br(e($c['proof_description'])) ?></p>
                    <?php if ($c['proof_photo']): ?><img class="proof-thumb zoomable-image" src="<?= e(photo_url($c['proof_photo'])) ?>" alt="Ownership proof provided by <?= e($c['claimant_name']) ?>"><?php if ($c['proof_photo_description']): ?><p class="form-hint"><?= e($c['proof_photo_description']) ?></p><?php endif; ?><?php endif; ?>
                </section>
                <section><h3>Finder's private marks</h3><p><?= $c['identifying_marks'] !== null && $c['identifying_marks'] !== '' ? nl2br(e($c['identifying_marks'])) : '<em>None recorded</em>' ?></p></section>
            </div>
            <?php if ($c['claim_status'] === 'pending'): ?>
                <form method="post" class="decision-form">
                    <input type="hidden" name="claim_id" value="<?= (int)$c['claim_id'] ?>">
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <textarea name="admin_remarks" rows="2" maxlength="1000" placeholder="Remarks (required when rejecting)"></textarea>
                    <button type="submit" name="decision" value="approve" class="btn" onclick="return confirm('Approve this claim? Other pending claims will be rejected.')">Approve</button>
                    <button type="submit" name="decision" value="reject" class="btn btn-danger" onclick="return confirm('Reject this claim?')">Reject</button>
                </form>
            <?php else: ?>
                <p class="muted">Reviewed by <?= e($c['reviewer_name'] ?? 'unknown') ?> on <?= e(format_dt($c['resolved_at'])) ?>. Remarks: <?= e($c['admin_remarks'] ?: '—') ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
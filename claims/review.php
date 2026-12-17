<?php
require_once __DIR__ . '/../includes/authCheck.php';
require_login();

$finder_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks = trim((string)($_POST['remarks'] ?? ''));

    if (!in_array($decision, ['approve', 'reject'], true)) {
        set_flash('error', 'Choose approve or reject.');
        redirect('claims/review.php');
    }
    if ($decision === 'reject' && $remarks === '') {
        set_flash('error', 'Add a reason when rejecting a claim.');
        redirect('claims/review.php');
    }
    if (mb_strlen($remarks) > 1000) {
        set_flash('error', 'Remarks must be 1000 characters or fewer.');
        redirect('claims/review.php');
    }

    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare("SELECT c.item_id, c.claimant_id, i.item_name
            FROM claims c
            JOIN items i ON i.item_id = c.item_id
            WHERE c.claim_id = ? AND c.claim_status = 'pending'
              AND i.user_id = ? AND i.claim_verification = 'finder'
            FOR UPDATE");
        $stmt->bind_param('ii', $claim_id, $finder_id);
        $stmt->execute();
        $claim = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$claim) {
            throw new RuntimeException('This claim is no longer awaiting your review.');
        }

        $item_id = (int)$claim['item_id'];
        $claimant_id = (int)$claim['claimant_id'];
        $remarks_db = $remarks !== '' ? $remarks : null;
        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $stmt = $conn->prepare('UPDATE claims SET claim_status = ?, reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?');
        $stmt->bind_param('sisi', $status, $finder_id, $remarks_db, $claim_id);
        $stmt->execute();
        $stmt->close();

        if ($decision === 'approve') {
            $stmt = $conn->prepare("UPDATE items SET status = 'claim_pending' WHERE item_id = ?");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("SELECT claim_id, claimant_id FROM claims WHERE item_id = ? AND claim_status = 'pending' AND claim_id <> ?");
            $stmt->bind_param('ii', $item_id, $claim_id);
            $stmt->execute();
            $other_claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            $other_reason = 'Another claim for this item was verified.';
            $stmt = $conn->prepare("UPDATE claims SET claim_status = 'rejected', reviewed_by = ?, admin_remarks = ?, resolved_at = NOW() WHERE claim_id = ?");
            foreach ($other_claims as $other) {
                $other_id = (int)$other['claim_id'];
                $stmt->bind_param('isi', $finder_id, $other_reason, $other_id);
                $stmt->execute();
                add_notification($conn, (int)$other['claimant_id'], $other_id,
                    "Your claim for '{$claim['item_name']}' was rejected. {$other_reason}");
            }
            $stmt->close();
            add_notification($conn, $claimant_id, $claim_id,
                "The finder verified your claim for '{$claim['item_name']}'. Confirm receipt in My Claims.");
        } else {
            $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM claims WHERE item_id = ? AND claim_status IN ('pending', 'approved')");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $active_claims = (int)$stmt->get_result()->fetch_assoc()['n'];
            $stmt->close();
            if ($active_claims === 0) {
                $stmt = $conn->prepare("UPDATE items SET status = 'open' WHERE item_id = ? AND status = 'claim_pending'");
                $stmt->bind_param('i', $item_id);
                $stmt->execute();
                $stmt->close();
            }
            add_notification($conn, $claimant_id, $claim_id,
                "Your claim for '{$claim['item_name']}' was rejected." . ($remarks_db ? " Remarks: {$remarks_db}" : ''));
        }

        log_action($conn, $finder_id, 'finder_claim_' . $decision, "Claim #{$claim_id} on item #{$item_id}");
        $conn->commit();
        set_flash('success', $decision === 'approve'
            ? 'Claim verified. The claimant must confirm receipt to complete the handoff.'
            : 'Claim rejected.');
    } catch (Throwable $ex) {
        $conn->rollback();
        error_log('claims/review: ' . $ex->getMessage());
        set_flash('error', 'The claim decision could not be saved.');
    }
    redirect('claims/review.php');
}

$stmt = $conn->prepare("SELECT c.claim_id, c.proof_description, c.proof_photo, c.proof_photo_description, c.claim_status, c.admin_remarks, c.submitted_at,
        i.item_id, i.item_name, i.photo_path, i.identifying_marks, u.full_name AS claimant_name, u.email AS claimant_email
    FROM claims c
    JOIN items i ON i.item_id = c.item_id
    JOIN users u ON u.user_id = c.claimant_id
    WHERE i.user_id = ? AND i.claim_verification = 'finder'
    ORDER BY c.submitted_at DESC, c.claim_id DESC");
$stmt->bind_param('i', $finder_id);
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
// Group by item to make multiple ownership claims easier to compare.
$claims_by_item = [];
foreach ($claims as $claim) {
    $claims_by_item[$claim['item_id']]['item_name'] = $claim['item_name'];
    $claims_by_item[$claim['item_id']]['photo_path'] = $claim['photo_path'];
    $claims_by_item[$claim['item_id']]['claims'][] = $claim;
}

$page_title = 'Review Claims';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Claims to review</h1>
<?php if (!$claims): ?>
  <div class="empty-state">No claims have been submitted for your found items.</div>
<?php else: ?>
  <?php foreach ($claims_by_item as $item_id => $item_group): ?>
    <section class="claim-group-card">
      <header class="claim-group-heading">
        <img class="table-thumb zoomable-image" src="<?= e(photo_url($item_group['photo_path'])) ?>" alt="<?= e($item_group['item_name']) ?>">
        <div><h2><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item_id ?>"><?= e($item_group['item_name']) ?></a></h2>
          <span class="muted"><?= count($item_group['claims']) ?> claim(s) for this item</span></div>
      </header>
      <div class="claim-list-scroll">
      <?php foreach ($item_group['claims'] as $claim): ?>
        <article class="claim-entry">
          <h3><?= e($claim['claimant_name']) ?> <span class="badge status-<?= e($claim['claim_status']) ?>"><?= e(ucfirst($claim['claim_status'])) ?></span></h3>
          <p class="muted"><?= e($claim['claimant_email']) ?> · Submitted <?= e(format_dt($claim['submitted_at'])) ?></p>
          <div class="claim-compare">
            <section><h3>Claimant's proof</h3><p><?= nl2br(e($claim['proof_description'])) ?></p>
              <?php if ($claim['proof_photo']): ?><img class="proof-thumb zoomable-image" src="<?= e(photo_url($claim['proof_photo'])) ?>" alt="Ownership proof provided by <?= e($claim['claimant_name']) ?>"><?php if ($claim['proof_photo_description']): ?><p class="form-hint"><?= e($claim['proof_photo_description']) ?></p><?php endif; ?><?php endif; ?></section>
            <section><h3>Private identifying marks</h3><p><?= $claim['identifying_marks'] ? nl2br(e($claim['identifying_marks'])) : 'No marks were recorded.' ?></p></section>
          </div>
          <?php if ($claim['claim_status'] === 'pending'): ?>
            <form method="post" class="finder-decision">
              <?= csrf_field() ?>
              <input type="hidden" name="claim_id" value="<?= (int)$claim['claim_id'] ?>">
              <label for="remarks-<?= (int)$claim['claim_id'] ?>">Remarks (required to reject)</label>
              <textarea id="remarks-<?= (int)$claim['claim_id'] ?>" name="remarks" maxlength="1000" placeholder="Explain your decision."></textarea>
              <div class="btn-group"><button type="submit" name="decision" value="approve">Verify claim</button><button type="submit" name="decision" value="reject" class="btn-danger">Reject claim</button></div>
            </form>
          <?php else: ?><p class="muted"><?= $claim['admin_remarks'] ? e($claim['admin_remarks']) : 'No additional remarks.' ?></p><?php endif; ?>
        </article>
      <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

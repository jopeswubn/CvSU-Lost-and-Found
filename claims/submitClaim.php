<?php
// claims/submit_claim.php - a logged-in user submits proof of ownership for a found item
require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$uid     = (int)$_SESSION['user_id'];
$item_id = (int)($_GET['item_id'] ?? $_POST['item_id'] ?? 0);

// ---- Eligibility checks (also repeated under lock on POST) ----
$stmt = $conn->prepare("SELECT item_id, item_name, report_type, status, user_id FROM items WHERE item_id = ?");
$stmt->bind_param('i', $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    set_flash('error', 'That item does not exist.');
    redirect('/items/search.php');
}
if ($item['report_type'] !== 'found') {
    set_flash('error', 'Only found items can be claimed.');
    redirect('/items/view.php?id=' . $item_id);
}
if (!in_array($item['status'], ['open', 'claim_pending'], true)) {
    set_flash('error', 'This item can no longer be claimed.');
    redirect('/items/view.php?id=' . $item_id);
}
if ((int)$item['user_id'] === $uid) {
    set_flash('error', 'You cannot claim an item that you reported yourself.');
    redirect('/items/view.php?id=' . $item_id);
}

$stmt = $conn->prepare("SELECT claim_id FROM claims WHERE item_id = ? AND claimant_id = ? AND claim_status = 'pending' LIMIT 1");
$stmt->bind_param('ii', $item_id, $uid);
$stmt->execute();
$already = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($already) {
    set_flash('info', 'You already have a pending claim for this item.');
    redirect('/claims/my_claims.php');
}

// ---- Handle POST ----
$errors = [];
$old = ['proof_description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proof = trim($_POST['proof_description'] ?? '');
    $old['proof_description'] = $proof;
    $len = mb_strlen($proof);

    if ($len < 20)       $errors[] = 'Please describe your proof in at least 20 characters.';
    elseif ($len > 2000) $errors[] = 'Proof description must be 2000 characters or fewer.';

    if (!$errors) {
        try {
            $conn->begin_transaction();

            // Re-check the item under lock
            $stmt = $conn->prepare("SELECT status, user_id, item_name FROM items WHERE item_id = ? FOR UPDATE");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $locked = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$locked || !in_array($locked['status'], ['open', 'claim_pending'], true)) {
                $conn->rollback();
                set_flash('error', 'Sorry, this item was just claimed by someone else.');
                redirect('/items/view.php?id=' . $item_id);
            }

            // Re-check duplicate pending claim under lock
            $stmt = $conn->prepare("SELECT claim_id FROM claims WHERE item_id = ? AND claimant_id = ? AND claim_status = 'pending' LIMIT 1");
            $stmt->bind_param('ii', $item_id, $uid);
            $stmt->execute();
            $dup = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($dup) {
                $conn->rollback();
                redirect('/claims/my_claims.php');
            }

            // Insert claim
            $stmt = $conn->prepare("INSERT INTO claims (item_id, claimant_id, proof_description, claim_status, submitted_at) VALUES (?, ?, ?, 'pending', NOW())");
            $stmt->bind_param('iis', $item_id, $uid, $proof);
            $stmt->execute();
            $claim_id = (int)$conn->insert_id;
            $stmt->close();

            // Item -> claim_pending
            $stmt = $conn->prepare("UPDATE items SET status = 'claim_pending' WHERE item_id = ?");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $stmt->close();

            // Notifications: finder + every admin (except finder and claimant)
            $finder_id = (int)$locked['user_id'];
            $name      = $locked['item_name'];
            add_notification($conn, $finder_id, $claim_id, "Someone submitted a claim for your found item '{$name}'.");
            notify_admins($conn, $claim_id, "New claim awaiting review for '{$name}'.", [$finder_id, $uid]);

            log_action($conn, 'claim_submitted', "claim #{$claim_id} on item #{$item_id}");

            $conn->commit();
        } catch (Throwable $ex) {
            $conn->rollback();
            error_log('submit_claim: ' . $ex->getMessage());
            $errors[] = 'Something went wrong while saving your claim. Please try again.';
        }

        if (!$errors) {
            set_flash('success', 'Your claim was submitted and is waiting for admin review.');
            redirect('/claims/my_claims.php');
        }
    }
}

$page_title = 'Claim item';
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Claim: <?= e($item['item_name']) ?></h1>

<div class="card" style="max-width:640px;">
    <p>To protect the finder, the identifying marks of this item are kept private. Describe something <strong>only the real owner would know</strong>
       (marks, contents, serial number, lock-screen picture, etc.). An admin will compare your answer with the finder's private notes.</p>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="" novalidate>
        <input type="hidden" name="item_id" value="<?= (int)$item_id ?>">
        <div class="form-group">
            <label for="proof_description">Proof of ownership (20-2000 characters)</label>
            <textarea id="proof_description" name="proof_description" rows="7" minlength="20" maxlength="2000" required><?= e($old['proof_description']) ?></textarea>
        </div>
        <div class="btn-group">
            <button type="submit" class="btn btn-success">Submit claim</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item_id ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

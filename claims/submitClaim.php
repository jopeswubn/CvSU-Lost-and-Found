<?php
// Submit a proof-of-ownership claim for a found item.

require_once __DIR__ . '/../includes/authCheck.php';
require_login();

$user_id = (int)$_SESSION['user_id'];
$item_id = (int)($_GET['item_id'] ?? $_POST['item_id'] ?? 0);

$stmt = $conn->prepare("SELECT i.*, c.category_name, l.location_name
    FROM items i
    JOIN categories c ON c.category_id = i.category_id
    JOIN locations l  ON l.location_id = i.location_id
    WHERE i.item_id = ?");
$stmt->bind_param('i', $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ---- Can this user claim this item? ----
if (!$item || $item['report_type'] !== 'found') {
    set_flash('error', 'Only found items can be claimed.');
    redirect('items/search.php');
}
if (!in_array($item['status'], ['open', 'claim_pending'], true)) {
    set_flash('error', 'This item is no longer open for claims.');
    redirect('items/view.php?id=' . $item_id);
}
if ((int)$item['user_id'] === $user_id) {
    set_flash('error', 'You cannot claim an item that you reported yourself.');
    redirect('items/view.php?id=' . $item_id);
}

$stmt = $conn->prepare("SELECT claim_id FROM claims WHERE item_id = ? AND claimant_id = ? AND claim_status = 'pending'");
$stmt->bind_param('ii', $item_id, $user_id);
$stmt->execute();
$stmt->store_result();
$has_pending = $stmt->num_rows > 0;
$stmt->close();
if ($has_pending) {
    set_flash('error', 'You already have a pending claim for this item.');
    redirect('claims/myClaims.php');
}
$stmt = $conn->prepare("SELECT claim_id FROM claims WHERE item_id = ? AND claim_status = 'approved' LIMIT 1");
$stmt->bind_param('i', $item_id);
$stmt->execute();
$has_approved = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($has_approved) {
    set_flash('error', 'An approved claim is awaiting pickup confirmation.');
    redirect('items/view.php?id=' . $item_id);
}

$errors = [];
$proof_description = '';
$proof_photo_description = '';
$proof_photo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proof_description = trim($_POST['proof_description'] ?? '');
    $proof_photo_description = trim($_POST['proof_photo_description'] ?? '');

    if (mb_strlen($proof_description) < 20) {
        $errors[] = 'Please describe your proof of ownership in at least 20 characters.';
    }
    if (mb_strlen($proof_description) > 2000) {
        $errors[] = 'Proof description must be 2000 characters or fewer.';
    }
    if (mb_strlen($proof_photo_description) > 255) {
        $errors[] = 'Photo description must be 255 characters or fewer.';
    }

    if (empty($errors)) {
        require_once __DIR__ . '/../includes/uploadHelper.php';
        [$uploaded, $upload_result] = upload_photo($_FILES['proof_photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if (!$uploaded) {
            $errors[] = $upload_result;
        } else {
            $proof_photo = $upload_result;
        }
    }

    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            // Lock the item row and re-check its status
            $stmt = $conn->prepare('SELECT status FROM items WHERE item_id = ? FOR UPDATE');
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $current = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$current || !in_array($current['status'], ['open', 'claim_pending'], true)) {
                throw new RuntimeException('Item is no longer open for claims.');
            }
            $stmt = $conn->prepare("SELECT claim_id FROM claims WHERE item_id = ? AND claim_status = 'approved' LIMIT 1");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $approved_claim = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($approved_claim) {
                throw new RuntimeException('An approved claim is awaiting pickup confirmation.');
            }
            $stmt = $conn->prepare("SELECT claim_id FROM claims WHERE item_id = ? AND claimant_id = ? AND claim_status = 'pending' LIMIT 1");
            $stmt->bind_param('ii', $item_id, $user_id);
            $stmt->execute();
            $duplicate_claim = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($duplicate_claim) {
                throw new RuntimeException('A pending claim already exists for this user and item.');
            }

            $stmt = $conn->prepare("INSERT INTO claims (item_id, claimant_id, proof_description, proof_photo, proof_photo_description, claim_status, submitted_at)
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->bind_param('iisss', $item_id, $user_id, $proof_description, $proof_photo, $proof_photo_description);
            $stmt->execute();
            $claim_id = $stmt->insert_id;
            $stmt->close();

            $stmt = $conn->prepare("UPDATE items SET status = 'claim_pending' WHERE item_id = ?");
            $stmt->bind_param('i', $item_id);
            $stmt->execute();
            $stmt->close();

            if ($item['claim_verification'] === 'finder') {
                add_notification($conn, (int)$item['user_id'], $claim_id,
                    'A new claim needs your review for "' . $item['item_name'] . '".');
            } else {
                add_notification($conn, (int)$item['user_id'], $claim_id,
                    'Someone submitted a claim on your found item "' . $item['item_name'] . '".');
                notify_admins($conn, $claim_id,
                    'New claim awaiting admin review for "' . $item['item_name'] . '".',
                    [(int)$item['user_id'], $user_id]);
            }

            log_action($conn, $user_id, 'claim_submitted', 'Submitted claim #' . $claim_id . ' for item #' . $item_id . ' (' . $item['item_name'] . ').');

            $conn->commit();
        } catch (Throwable $ex) {
            $conn->rollback();
            delete_photo($proof_photo);
            $errors[] = 'Your claim could not be saved. Please try again.';
        }

        if (empty($errors)) {
            $reviewer = $item['claim_verification'] === 'finder' ? 'The finder will review it.' : 'An admin will review it.';
            set_flash('success', 'Your claim was submitted. ' . $reviewer);
            redirect('claims/myClaims.php'); // PRG
        }
    } elseif ($proof_photo !== null) {
        delete_photo($proof_photo);
    }
}

$page_title = 'Claim Item';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
    <h1>Claim: <?= e($item['item_name']) ?></h1>
    <p class="muted">
        Found at <?= e($item['location_name']) ?> on <?= e(format_dt($item['date_time'])) ?> &middot; Category: <?= e($item['category_name']) ?>
    </p>
    <div class="notice">
        To protect the real owner, unique details of this item are hidden. Prove it is yours by describing
        what only the owner would know: contents, marks, serial numbers, lock-screen picture, and so on.
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="" data-validate novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="item_id" value="<?= (int)$item_id ?>">
        <div class="form-group">
            <label for="proof_description">Proof of ownership</label>
            <textarea id="proof_description" name="proof_description" placeholder="Describe details only the owner would know." required minlength="20" maxlength="2000" style="min-height:160px;"><?= e($proof_description) ?></textarea>
        </div>
        <div class="form-group">
            <label for="proof_photo">Photo showing your proof (optional)</label>
            <input id="proof_photo" name="proof_photo" type="file" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">
            <label for="proof_photo_description">Short photo description (optional)</label>
            <input id="proof_photo_description" name="proof_photo_description" type="text" maxlength="255" placeholder="Briefly explain what the photo shows." value="<?= e($proof_photo_description) ?>">
        </div>
        <div class="btn-group">
            <button type="submit" class="btn btn-success">Submit claim</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item_id ?>">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// items/view.php - details of one item + claim button

require_once __DIR__ . '/../includes/auth_check.php';

$item_id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT i.*, c.category_name, l.location_name, l.zone, u.full_name AS reporter_name
    FROM items i
    JOIN categories c ON c.category_id = i.category_id
    JOIN locations l  ON l.location_id = i.location_id
    JOIN users u      ON u.user_id = i.user_id
    WHERE i.item_id = ?");
$stmt->bind_param('i', $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    set_flash('error', 'That item could not be found.');
    redirect('items/search.php');
}

$current_user_id = is_logged_in() ? (int)$_SESSION['user_id'] : 0;
$is_owner = ($current_user_id === (int)$item['user_id']);

// Has this user already claimed this item?
$my_claim = null;
if ($current_user_id) {
    $stmt = $conn->prepare('SELECT claim_status FROM claims WHERE item_id = ? AND claimant_id = ? ORDER BY claim_id DESC LIMIT 1');
    $stmt->bind_param('ii', $item_id, $current_user_id);
    $stmt->execute();
    $my_claim = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$is_claimable = $item['report_type'] === 'found' && in_array($item['status'], ['open', 'claim_pending'], true);
// Found-item marks are private: they are what we compare claims against
$can_see_marks = ($item['report_type'] === 'lost') || $is_owner || is_admin();
$can_edit = $is_owner && !in_array($item['status'], ['claimed', 'returned'], true);

$page_title = $item['item_name'];
require_once __DIR__ . '/../includes/header.php';
?>
<p><a href="<?= BASE_URL ?>/items/search.php">&larr; Back to all items</a></p>

<div class="card">
    <div class="detail-layout">
        <div>
            <img class="detail-img" src="<?= e(photo_url($item['photo_path'])) ?>" alt="<?= e($item['item_name']) ?>">
        </div>
        <div>
            <div class="item-card-tags" style="margin-bottom:8px;">
                <span class="tag <?= $item['report_type'] === 'lost' ? 'tag-lost' : 'tag-found' ?>"><?= e(ucfirst($item['report_type'])) ?></span>
                <?= status_badge($item['status']) ?>
            </div>
            <h1><?= e($item['item_name']) ?></h1>

            <dl class="detail-list">
                <dt>Category</dt><dd><?= e($item['category_name']) ?></dd>
                <dt>Location</dt><dd><?= e($item['location_name']) ?> (<?= e($item['zone']) ?>)</dd>
                <dt><?= $item['report_type'] === 'lost' ? 'Date lost' : 'Date found' ?></dt><dd><?= e(format_dt($item['date_time'])) ?></dd>
                <dt>Description</dt><dd><?= e($item['description']) ?></dd>
                <dt>Identifying marks</dt>
                <dd>
                    <?php if ($can_see_marks): ?>
                        <?= $item['identifying_marks'] !== null && $item['identifying_marks'] !== '' ? e($item['identifying_marks']) : '<span class="muted">None provided</span>' ?>
                        <?php if ($item['report_type'] === 'found'): ?><br><span class="muted small">(Hidden from the public to verify ownership claims.)</span><?php endif; ?>
                    <?php else: ?>
                        <span class="muted">Hidden to protect against false claims. Describe them in your claim.</span>
                    <?php endif; ?>
                </dd>
                <?php if ($item['report_type'] === 'found' && $item['storage_status']): ?>
                    <dt>Item is kept</dt><dd><?= e($item['storage_status']) ?></dd>
                <?php endif; ?>
                <?php if ($item['report_type'] === 'lost' && $item['contact_preference']): ?>
                    <dt>Contact preference</dt><dd><?= e($item['contact_preference']) ?></dd>
                <?php endif; ?>
                <dt>Reported by</dt><dd><?= e($item['reporter_name']) ?> on <?= e(format_dt($item['created_at'])) ?></dd>
            </dl>

            <div class="btn-group" style="margin-top:20px;">
                <?php if ($is_claimable && !$is_owner): ?>
                    <?php if (!is_logged_in()): ?>
                        <a class="btn" href="<?= BASE_URL ?>/auth/login.php">Log in to claim this item</a>
                    <?php elseif ($my_claim && $my_claim['claim_status'] === 'pending'): ?>
                        <span class="badge badge-pending">You already have a pending claim on this item</span>
                    <?php else: ?>
                        <a class="btn btn-success" href="<?= BASE_URL ?>/claims/submit_claim.php?item_id=<?= (int)$item['item_id'] ?>">This is mine - claim it</a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($can_edit): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/items/edit.php?id=<?= (int)$item['item_id'] ?>">Edit</a>
                <?php endif; ?>
                <?php if ($is_owner): ?>
                    <form class="inline-form" method="post" action="<?= BASE_URL ?>/items/delete.php" data-confirm="Delete this report permanently? Any claims on it will be removed too.">
                        <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
                        <input type="hidden" name="return_to" value="items/search.php">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

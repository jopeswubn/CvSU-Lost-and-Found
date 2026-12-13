<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/report_helpers.php';
// Public page: guests may view items.

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare(
    "SELECT i.*, c.category_name, l.location_name, l.zone, u.full_name
       FROM items i
       LEFT JOIN categories c ON c.category_id = i.categories
       LEFT JOIN locations  l ON l.location_id = i.locations
       LEFT JOIN users      u ON u.user_id     = i.users
      WHERE i.item_id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    rpt_flash('error', 'That item does not exist or was removed.');
    redirect('items/search.php');
}

$logged_in = is_logged_in();
$uid = $logged_in ? (int)$_SESSION['user_id'] : 0;
$is_owner = $logged_in && $uid === (int)$item['users'];
$is_admin_user = $logged_in && is_admin();
$is_found = ($item['report_type'] === 'found');
$status = $item['status_'] ?? 'open';

$can_see_marks = !$is_found || $is_owner || $is_admin_user;   // found-item marks are the ownership secret
$can_edit = $is_owner && !in_array($status, ['claimed', 'returned'], true);
$can_delete = $is_owner || $is_admin_user;
$can_claim = $logged_in && $is_found && !$is_owner && in_array($status, ['open', 'claim_pending'], true);

$page_title = $item['item_name'];
include __DIR__ . '/../includes/header.php';
?>
<section class="item-detail">
  <p><a href="<?= e(BASE_URL) ?>/items/search.php">&larr; Back to browse</a></p>

  <div class="detail-grid">
    <div class="detail-photo">
      <img src="<?= e(rpt_photo_url($item['photo_path'])) ?>" alt="<?= e($item['item_name']) ?>" class="detail-img">
    </div>

    <div class="detail-info">
      <p>
        <span class="tag tag-<?= e($item['report_type']) ?>"><?= $is_found ? 'Found' : 'Lost' ?></span>
        <?= rpt_badge($status) ?>
      </p>
      <h1><?= e($item['item_name']) ?></h1>

      <dl class="detail-list">
        <dt>Category</dt><dd><?= e($item['category_name'] ?? '-') ?></dd>
        <dt><?= $is_found ? 'Found at' : 'Lost at' ?></dt>
        <dd><?= e($item['location_name'] ?? '-') ?><?= !empty($item['zone']) ? ' (' . e($item['zone']) . ')' : '' ?></dd>
        <dt><?= $is_found ? 'Date found' : 'Date lost' ?></dt><dd><?= e(rpt_format_dt($item['date_time'])) ?></dd>
        <?php if ($is_found): ?>
          <dt>Currently</dt><dd><?= e($item['storage_status'] ?? '-') ?></dd>
        <?php elseif (!empty($item['contact_preference'])): ?>
          <dt>Contact preference</dt><dd><?= e($item['contact_preference']) ?></dd>
        <?php endif; ?>
        <dt>Reported by</dt><dd><?= e($item['full_name'] ?? 'Unknown') ?></dd>
        <dt>Reported on</dt><dd><?= e(rpt_format_dt($item['created_at'])) ?></dd>
      </dl>

      <h3>Description</h3>
      <p><?= nl2br(e($item['description'])) ?></p>

      <h3>Identifying marks</h3>
      <?php if ($can_see_marks): ?>
        <p><?= !empty($item['identifying_marks']) ? nl2br(e($item['identifying_marks'])) : '<em>None provided.</em>' ?></p>
      <?php else: ?>
        <p class="notice">Identifying marks are hidden to protect the real owner. If this is yours,
           submit a claim and describe what only the owner would know.</p>
      <?php endif; ?>

      <div class="detail-actions">
        <?php if ($can_claim): ?>
          <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/claims/submit_claim.php?item_id=<?= (int)$item['item_id'] ?>">Claim this item</a>
        <?php elseif (!$logged_in && $is_found && in_array($status, ['open', 'claim_pending'], true)): ?>
          <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/auth/login.php">Log in to claim this item</a>
        <?php endif; ?>

        <?php if ($can_edit): ?>
          <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/items/edit.php?id=<?= (int)$item['item_id'] ?>">Edit</a>
        <?php endif; ?>

        <?php if ($can_delete): ?>
          <form method="post" action="<?= e(BASE_URL) ?>/items/delete.php" class="inline-form"
                onsubmit="return confirm('Delete this report permanently? Its claims and photo will be removed too.');">
            <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
            <input type="hidden" name="return_to" value="<?= $is_admin_user && !$is_owner ? 'admin_items' : 'search' ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
// ADD to items/view.php where the action buttons are printed
$can_claim = is_logged_in()
    && $item['report_type'] === 'found'
    && in_array($item['status'], ['open', 'claim_pending'], true)
    && (int)$item['user_id'] !== (int)$_SESSION['user_id'];
?>
<?php if ($can_claim): ?>
    <a class="btn btn-success" href="<?= BASE_URL ?>/claims/submit_claim.php?item_id=<?= (int)$item['item_id'] ?>">Claim this item</a>
<?php endif; ?>

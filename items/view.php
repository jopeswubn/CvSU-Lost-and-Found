<?php
require_once __DIR__ . '/../includes/authCheck.php';
require_once __DIR__ . '/../includes/reportHelpers.php';
// Public page: guests may view items.

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare(
    "SELECT i.*, c.category_name, l.location_name, u.full_name
       FROM items i
       LEFT JOIN categories c ON c.category_id = i.category_id
       LEFT JOIN locations  l ON l.location_id = i.location_id
       LEFT JOIN users      u ON u.user_id     = i.user_id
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
$is_owner = $logged_in && $uid === (int)$item['user_id'];
$is_admin_user = $logged_in && is_admin();
$is_found = ($item['report_type'] === 'found');
$status = $item['status'] ?? 'open';

$can_see_marks = !$is_found || $is_owner || $is_admin_user;   // found-item marks are the ownership secret
$can_edit = $is_owner && $status !== 'claimed';
$can_delete = $is_owner || $is_admin_user;
$can_claim = $logged_in && $is_found && !$is_owner && in_array($status, ['open', 'claim_pending'], true);
$can_confirm_found_match = $is_owner && $is_found && $status !== 'claimed';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_found') {
    csrf_check();
    $lost_item_id = (int)($_POST['lost_item_id'] ?? 0);
    $matched_lost_item = null;
    if ($can_confirm_found_match) {
        foreach (rpt_find_item_matches($conn, $id) as $match) {
            if ((int)$match['item_id'] === $lost_item_id) {
                $matched_lost_item = $match;
                break;
            }
        }
    }

    if (!$matched_lost_item) {
        set_flash('error', 'That lost report is no longer an eligible match.');
    } else {
        $lost_owner_id = (int)$matched_lost_item['user_id'];
        if (rpt_has_finder_confirmation($conn, $id, $lost_item_id, $lost_owner_id)) {
            set_flash('success', 'The lost item reporter has already been notified.');
        } else {
            add_notification($conn, $lost_owner_id, null, rpt_finder_confirmation_message($id, $lost_item_id), $id);
            set_flash('success', 'The lost item reporter has been notified.');
        }
    }
    redirect('items/view.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_lost_received') {
    csrf_check();
    $lost_item_id = (int)($_POST['lost_item_id'] ?? 0);
    try {
        $conn->begin_transaction();
        if (!$logged_in || !$is_found) {
            throw new RuntimeException('Only a lost-item owner can confirm receipt.');
        }

        $stmt = $conn->prepare("SELECT item_id, user_id, report_type, status
                                  FROM items
                                 WHERE item_id IN (?, ?)
                                 ORDER BY item_id
                                 FOR UPDATE");
        $stmt->bind_param('ii', $id, $lost_item_id);
        $stmt->execute();
        $locked_items = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $locked_item) {
            $locked_items[(int)$locked_item['item_id']] = $locked_item;
        }
        $stmt->close();

        $found_item = $locked_items[$id] ?? null;
        $lost_item = $locked_items[$lost_item_id] ?? null;
        if (!$found_item || $found_item['report_type'] !== 'found'
            || !in_array($found_item['status'], ['open', 'claimed'], true)
            || !$lost_item || $lost_item['report_type'] !== 'lost'
            || (int)$lost_item['user_id'] !== $uid
            || $lost_item['status'] === 'claimed') {
            throw new RuntimeException('The matched reports are no longer available for receipt confirmation.');
        }

        $is_match = false;
        foreach (rpt_find_item_matches($conn, $id) as $match) {
            if ((int)$match['item_id'] === $lost_item_id && (int)$match['user_id'] === $uid) {
                $is_match = true;
                break;
            }
        }
        if (!$is_match || !rpt_has_finder_confirmation($conn, $id, $lost_item_id, $uid)) {
            throw new RuntimeException('The finder has not confirmed this match.');
        }

        $stmt = $conn->prepare("UPDATE items SET status = 'claimed'
                                 WHERE item_id = ? AND user_id = ? AND report_type = 'lost'
                                   AND status <> 'claimed'");
        $stmt->bind_param('ii', $lost_item_id, $uid);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('The lost report status changed before confirmation.');
        $stmt->close();

        if ($found_item['status'] === 'open') {
            $stmt = $conn->prepare("UPDATE items SET status = 'claimed'
                                     WHERE item_id = ? AND report_type = 'found' AND status = 'open'");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) throw new RuntimeException('The found report status changed before confirmation.');
            $stmt->close();
        }

        add_notification($conn, (int)$found_item['user_id'], null,
            'The lost-item owner confirmed receiving found report #' . $id . '.', $id);
        log_action($conn, $uid, 'lost_item_received', 'Confirmed receipt of found report #' . $id
            . '; lost report #' . $lost_item_id . ' was claimed.');
        $conn->commit();
        set_flash('success', 'Receipt confirmed. Both reports are now marked claimed.');
    } catch (Throwable $ex) {
        $conn->rollback();
        error_log('items/view receipt confirmation: ' . $ex->getMessage());
        set_flash('error', 'Receipt could not be confirmed. Refresh the page and try again.');
    }
    redirect('items/view.php?id=' . $id);
}

$matching_lost_items = $is_found ? rpt_find_item_matches($conn, $id) : [];
$owned_lost_matches = [];
foreach ($matching_lost_items as $index => $match) {
    $finder_confirmed = rpt_has_finder_confirmation(
        $conn,
        $id,
        (int)$match['item_id'],
        (int)$match['user_id']
    );
    $matching_lost_items[$index]['finder_confirmed'] = $finder_confirmed;
    if ($logged_in && !$is_owner && in_array($status, ['open', 'claimed'], true)
        && (int)$match['user_id'] === $uid && $finder_confirmed) {
        $owned_lost_matches[] = $match;
    }
}

$page_title = $item['item_name'];
$back_url = BASE_URL . '/items/search.php';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$referer_parts = parse_url($referer);
$request_host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$referer_host = strtolower((string)($referer_parts['host'] ?? $request_host));
$referer_path = rawurldecode($referer_parts['path'] ?? '');
$base_path = rtrim(BASE_URL, '/');
// Accept only a same-app referrer so the back link cannot send users off-site.
$same_app = $referer_host === $request_host
    && ($base_path === '' || strpos($referer_path, $base_path . '/') === 0);
if ($same_app && $referer_path !== BASE_URL . '/items/view.php') {
    $back_url = $referer_path . (!empty($referer_parts['query']) ? '?' . $referer_parts['query'] : '');
}
include __DIR__ . '/../includes/header.php';
?>
<section class="item-detail">
  <p><a href="<?= e($back_url) ?>">&larr; Back</a></p>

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
        <dd><?= e($item['location_name'] ?? '-') ?></dd>
        <dt><?= $is_found ? 'Date found' : 'Date lost' ?></dt><dd><?= e(rpt_format_dt($item['date_time'])) ?></dd>
        <?php if (!empty($item['item_color'])): ?><dt>Color</dt><dd><?= e($item['item_color']) ?></dd><?php endif; ?>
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
          <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/claims/submitClaim.php?item_id=<?= (int)$item['item_id'] ?>">Claim this item</a>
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
  <?php if ($can_confirm_found_match): ?>
    <section class="feature-section" aria-labelledby="possible-matches-heading">
      <h2 id="possible-matches-heading">Possible lost item matches</h2>
      <p class="hint">These lost reports match this found item by category and at least one of location, color, or date.</p>
      <?php if (!$matching_lost_items): ?>
        <p class="empty-state">No possible lost-item matches were found.</p>
      <?php else: ?>
        <div class="lookup-grid">
          <?php foreach ($matching_lost_items as $match): ?>
            <article class="claim-card">
              <h3><a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int)$match['item_id'] ?>"><?= e($match['item_name']) ?></a></h3>
              <p><strong><?= e($match['match_strength']) ?> match (<?= (int)$match['match_score'] ?>/4)</strong></p>
              <p class="muted">
                <?= e($match['category_name']) ?> &middot;
                <?= e($match['location_name']) ?> &middot;
                <?= e($match['item_date']) ?>
                <?= $match['item_color'] !== '' ? '&middot; ' . e($match['item_color']) : '' ?>
              </p>
              <?php if ($match['finder_confirmed']): ?>
                <p class="muted">The lost-item reporter has been notified and can confirm receipt.</p>
              <?php else: ?>
                <form method="post" action="">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="confirm_found">
                  <input type="hidden" name="lost_item_id" value="<?= (int)$match['item_id'] ?>">
                  <button type="submit" class="btn">I found this item</button>
                </form>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
  <?php if ($owned_lost_matches): ?>
    <section class="feature-section" aria-labelledby="confirm-received-heading">
      <h2 id="confirm-received-heading">Confirm you received your lost item</h2>
      <p class="hint">The finder confirmed a match. Confirm only after you have received the item.</p>
      <div class="lookup-grid">
        <?php foreach ($owned_lost_matches as $match): ?>
          <article class="claim-card">
            <h3><?= e($match['item_name']) ?></h3>
            <p><strong><?= e($match['match_strength']) ?> match (<?= (int)$match['match_score'] ?>/4)</strong></p>
            <form method="post" action="" onsubmit="return confirm('Confirm that you received this item?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="confirm_lost_received">
              <input type="hidden" name="lost_item_id" value="<?= (int)$match['item_id'] ?>">
              <button type="submit" class="btn">Confirm received</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Home';
$homeItems = $pdo->query("SELECT i.item_id, i.item_name, i.item_color, i.report_type, i.status,
        i.date_time, i.photo_path, c.category_name, l.location_name
    FROM items i
    LEFT JOIN categories c ON c.category_id = i.category_id
    LEFT JOIN locations l ON l.location_id = i.location_id
    WHERE i.status <> 'returned'
    ORDER BY i.created_at DESC, i.item_id DESC
    LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Lost something? Found something?</h1>
  <p>Browse recent campus reports or submit a report to help reunite owners with their belongings.</p>
  <div class="btn-group">
    <a class="btn" href="<?= BASE_URL ?>/items/report_lost.php">Report an item</a>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/items/search.php">Browse items</a>
  </div>
</section>

<section class="recent-items">
  <div class="section-head">
    <h2>Recent items</h2>
    <a href="<?= BASE_URL ?>/items/search.php">Browse more items</a>
  </div>
  <?php if (!$homeItems): ?>
    <div class="empty-state">No item reports have been posted yet.</div>
  <?php else: ?>
    <div class="item-grid">
      <?php foreach ($homeItems as $item): ?>
        <?php $photo = $item['photo_path'] ? BASE_URL . '/uploads/' . rawurlencode(basename($item['photo_path'])) : BASE_URL . '/assets/images/placeholder.svg?v=20261216'; ?>
        <article class="item-card">
          <a class="item-card-link" href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item['item_id'] ?>">
            <img src="<?= e($photo) ?>" alt="<?= e($item['item_name']) ?>" loading="lazy">
            <div class="item-card-body">
              <span class="badge badge-<?= e($item['report_type']) ?>"><?= e(ucfirst($item['report_type'])) ?></span>
              <span class="badge status-<?= e($item['status']) ?>"><?= e(ucfirst(str_replace('_', ' ', $item['status']))) ?></span>
              <h3><?= e($item['item_name']) ?></h3>
              <?php if ($item['item_color']): ?><p class="meta">Color: <?= e($item['item_color']) ?></p><?php endif; ?>
              <p class="meta"><?= e(implode(' · ', array_filter([$item['category_name'], $item['location_name']]))) ?></p>
              <p class="meta"><?= e(date('M j, Y', strtotime($item['date_time']))) ?></p>
            </div>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

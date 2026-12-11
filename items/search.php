<?php
// items/search.php : search, filter, sort and paginate items (self-contained)
// Written for PDO: config/db.php must define $pdo.
// Column names follow database/lostfound.sql (item_name, report_type, status_, ...).

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

// Fallback so this page runs even if nobody has defined e() yet
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
}

/* ---------- settings ---------- */
const SEARCH_PER_PAGE = 12;
const SEARCH_STATUSES = ['open', 'claim_pending', 'claimed', 'returned', 'unclaimed'];
const SEARCH_SORTS = [
    'newest' => 'i.date_time DESC, i.item_id DESC',
    'oldest' => 'i.date_time ASC, i.item_id ASC',
    'name'   => 'i.item_name ASC, i.item_id ASC',
];

/* ---------- helpers (all prefixed "search" so they can't clash with teammates' functions) ---------- */

/** One query-string value as a trimmed string (ignores ?q[]=x tricks). */
function searchInput(array $in, string $key): string {
    return (isset($in[$key]) && is_string($in[$key])) ? trim($in[$key]) : '';
}

/** Returns the date if it is a real Y-m-d date, otherwise ''. */
function searchCleanDate(string $d): string {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return ($x && $x->format('Y-m-d') === $d) ? $d : '';
}

/** Turn raw $_GET into a safe, complete filter array. */
function searchFilters(array $in): array {
    $type   = searchInput($in, 'type');
    $status = searchInput($in, 'status');
    $sort   = searchInput($in, 'sort');

    $f = [
        'q'        => mb_substr(searchInput($in, 'q'), 0, 100),
        'type'     => in_array($type, ['lost', 'found'], true) ? $type : '',
        'category' => max(0, (int)searchInput($in, 'category')),
        'location' => max(0, (int)searchInput($in, 'location')),
        'status'   => in_array($status, SEARCH_STATUSES, true) ? $status : '',
        'from'     => searchCleanDate(searchInput($in, 'from')),
        'to'       => searchCleanDate(searchInput($in, 'to')),
        'sort'     => array_key_exists($sort, SEARCH_SORTS) ? $sort : 'newest',
    ];
    if ($f['from'] !== '' && $f['to'] !== '' && $f['from'] > $f['to']) {
        [$f['from'], $f['to']] = [$f['to'], $f['from']];   // backwards dates: swap
    }
    return $f;
}

/** Build the WHERE clause. Values go through ? placeholders, never into the SQL text. */
function searchWhere(array $f): array {
    $where  = [];
    $params = [];

    // Keyword: every word must appear in the name, description or identifying marks
    if ($f['q'] !== '') {
        $words = preg_split('/\s+/', $f['q'], -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_slice($words, 0, 5) as $w) {
            $like = '%' . addcslashes($w, '\\%_') . '%';   // typed % or _ is plain text, not a wildcard
            $where[] = '(i.item_name LIKE ? OR i.description LIKE ? OR i.identifying_marks LIKE ?)';
            array_push($params, $like, $like, $like);
        }
    }

    if ($f['type'] !== '')  { $where[] = 'i.report_type = ?';  $params[] = $f['type']; }
    if ($f['category'] > 0) { $where[] = 'i.`categories` = ?'; $params[] = $f['category']; }
    if ($f['location'] > 0) { $where[] = 'i.`locations` = ?';  $params[] = $f['location']; }

    if ($f['status'] !== '') {
        $where[]  = 'i.status_ = ?';
        $params[] = $f['status'];
    } else {
        // Default view hides finished cases. Delete this line to show everything.
        $where[] = "(i.status_ IS NULL OR i.status_ <> 'returned')";
    }

    // Date range on date_time. "to" includes the whole last day.
    if ($f['from'] !== '') {
        $where[]  = 'i.date_time >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $next = (new DateTime($f['to']))->modify('+1 day')->format('Y-m-d');
        $where[]  = 'i.date_time < ?';
        $params[] = $next . ' 00:00:00';
    }

    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

/** Run the search. Returns ['items', 'total', 'page', 'pages']. Out-of-range pages are clamped. */
function searchRun(PDO $pdo, array $f, int $page = 1, int $perPage = SEARCH_PER_PAGE): array {
    [$whereSql, $params] = searchWhere($f);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM items i $whereSql");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $pages  = max(1, (int)ceil($total / $perPage));
    $page   = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;      // ints only, safe in the SQL text
    $order  = SEARCH_SORTS[$f['sort']];    // whitelisted, never user text

    $sql = "SELECT i.item_id, i.item_name, i.report_type, i.status_, i.date_time, i.photo_path,
                   c.category_name, l.location_name
              FROM items i
         LEFT JOIN categories c ON c.category_id = i.`categories`
         LEFT JOIN locations  l ON l.location_id = i.`locations`
            $whereSql
          ORDER BY $order
             LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/** One item card. Assumes photo_path is a file name inside uploads/. */
function searchRenderCard(array $it): void {
    // Built-in grey placeholder so no extra image file is needed
    $placeholder = 'data:image/svg+xml,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"><rect width="400" height="300" fill="#e5e7eb"/>'
      . '<text x="200" y="160" font-family="sans-serif" font-size="28" fill="#9ca3af" text-anchor="middle">No photo</text></svg>'
    );
    $photo  = !empty($it['photo_path']) ? '../uploads/' . ltrim($it['photo_path'], '/') : $placeholder;
    $type   = ($it['report_type'] ?? '') === 'found' ? 'found' : 'lost';
    $status = $it['status_'] ?? '';
    $date   = !empty($it['date_time']) ? date('M j, Y', strtotime($it['date_time'])) : '';
    $meta   = array_filter([$it['category_name'] ?? '', $it['location_name'] ?? '']);
    ?>
    <article class="item-card">
      <a class="item-card-link" href="view.php?id=<?= (int)$it['item_id'] ?>">
        <img src="<?= e($photo) ?>" alt="<?= e($it['item_name'] ?? 'Item photo') ?>" loading="lazy">
        <div class="item-card-body">
          <span class="badge badge-<?= e($type) ?>"><?= e(ucfirst($type)) ?></span>
          <?php if ($status !== ''): ?>
            <span class="badge badge-status status-<?= e($status) ?>"><?= e(ucfirst(str_replace('_', ' ', $status))) ?></span>
          <?php endif; ?>
          <h3><?= e($it['item_name'] ?? 'Untitled item') ?></h3>
          <?php if ($meta): ?><p class="meta"><?= e(implode(' · ', $meta)) ?></p><?php endif; ?>
          <?php if ($date !== ''): ?><p class="meta"><?= e($date) ?></p><?php endif; ?>
        </div>
      </a>
    </article>
    <?php
}

/** Prev / 1 … 4 5 [6] 7 8 … 20 / Next. Keeps every filter in the links. */
function searchRenderPagination(int $page, int $pages, array $query): void {
    if ($pages <= 1) return;

    unset($query['page']);
    $query = array_filter($query, fn($v) => $v !== '' && $v !== 0 && $v !== null);
    $url   = fn(int $p) => '?' . http_build_query($query + ['page' => $p]);

    $show = [1, $pages];
    for ($i = $page - 2; $i <= $page + 2; $i++) {
        if ($i > 1 && $i < $pages) $show[] = $i;
    }
    $show = array_unique($show);
    sort($show);

    echo '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) echo '<a href="' . e($url($page - 1)) . '" rel="prev">&laquo; Prev</a>';
    $last = 0;
    foreach ($show as $p) {
        if ($p - $last > 1) echo '<span class="gap">&hellip;</span>';
        if ($p === $page) echo '<span class="current" aria-current="page">' . $p . '</span>';
        else              echo '<a href="' . e($url($p)) . '">' . $p . '</a>';
        $last = $p;
    }
    if ($page < $pages) echo '<a href="' . e($url($page + 1)) . '" rel="next">Next &raquo;</a>';
    echo '</nav>';
}

/* ---------- page logic ---------- */
$filters = searchFilters($_GET);
$page    = (isset($_GET['page']) && is_string($_GET['page'])) ? (int)$_GET['page'] : 1;
$result  = searchRun($pdo, $filters, $page);

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$locations  = $pdo->query('SELECT location_id, location_name FROM locations ORDER BY location_name')->fetchAll();

$firstShown = $result['total'] ? ($result['page'] - 1) * SEARCH_PER_PAGE + 1 : 0;
$lastShown  = min($result['total'], $result['page'] * SEARCH_PER_PAGE);

$pageTitle = 'Browse Items';
require __DIR__ . '/../includes/header.php';
?>
<!-- Temporary styles. When Role 1's style.css is ready, give them these classes and delete this block. -->
<style>
  .search-form { display: flex; flex-wrap: wrap; gap: .5rem; margin: 1rem 0; align-items: center; }
  .search-form input[type="search"] { flex: 1 1 240px; }
  .result-count { color: #555; margin: .5rem 0 1rem; }
  .item-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
  .item-card { border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: #fff; }
  .item-card-link { color: inherit; text-decoration: none; display: block; }
  .item-card img { width: 100%; height: 160px; object-fit: cover; display: block; background: #eee; }
  .item-card-body { padding: .75rem; }
  .item-card h3 { margin: .4rem 0; font-size: 1rem; overflow-wrap: anywhere; }
  .item-card .meta { margin: .15rem 0; font-size: .85rem; color: #666; }
  .badge { display: inline-block; padding: .1rem .5rem; border-radius: 999px; font-size: .75rem; background: #eee; }
  .badge-lost  { background: #fee2e2; color: #991b1b; }
  .badge-found { background: #dcfce7; color: #166534; }
  .empty-state { text-align: center; padding: 2rem 1rem; color: #555; }
  .pagination { display: flex; flex-wrap: wrap; gap: .35rem; justify-content: center; margin: 1.5rem 0; }
  .pagination a, .pagination .current { padding: .35rem .7rem; border: 1px solid #ddd; border-radius: 6px; text-decoration: none; }
  .pagination .current { background: #166534; color: #fff; border-color: #166534; }
</style>

<h1>Browse Lost &amp; Found Items</h1>

<form method="get" action="search.php" class="search-form">
  <input type="search" name="q" placeholder="Search name, description, marks…"
         value="<?= e($filters['q']) ?>" maxlength="100">

  <select name="type">
    <option value="">Lost &amp; found</option>
    <option value="lost"  <?= $filters['type'] === 'lost'  ? 'selected' : '' ?>>Lost only</option>
    <option value="found" <?= $filters['type'] === 'found' ? 'selected' : '' ?>>Found only</option>
  </select>

  <select name="category">
    <option value="">All categories</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int)$c['category_id'] ?>" <?= $filters['category'] === (int)$c['category_id'] ? 'selected' : '' ?>>
        <?= e($c['category_name']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <select name="location">
    <option value="">All locations</option>
    <?php foreach ($locations as $l): ?>
      <option value="<?= (int)$l['location_id'] ?>" <?= $filters['location'] === (int)$l['location_id'] ? 'selected' : '' ?>>
        <?= e($l['location_name']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <select name="status">
    <option value="">Active items</option>
    <?php foreach (SEARCH_STATUSES as $s): ?>
      <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>>
        <?= e(ucfirst(str_replace('_', ' ', $s))) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <label>From <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
  <label>To   <input type="date" name="to"   value="<?= e($filters['to']) ?>"></label>

  <select name="sort">
    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
    <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
    <option value="name"   <?= $filters['sort'] === 'name'   ? 'selected' : '' ?>>Name A–Z</option>
  </select>

  <button type="submit" class="btn btn-primary">Search</button>
  <a href="search.php" class="btn">Reset</a>
</form>

<p class="result-count">
  <?php if ($result['total'] === 0): ?>
    No items found.
  <?php else: ?>
    Showing <?= $firstShown ?>–<?= $lastShown ?> of <?= $result['total'] ?> item<?= $result['total'] === 1 ? '' : 's' ?>
  <?php endif; ?>
</p>

<?php if ($result['total'] === 0): ?>
  <div class="empty-state">
    <p>Nothing matches your search. Try fewer filters or a different keyword.</p>
    <a href="search.php" class="btn">Clear filters</a>
  </div>
<?php else: ?>
  <div class="item-grid">
    <?php foreach ($result['items'] as $item) searchRenderCard($item); ?>
  </div>
  <?php searchRenderPagination($result['page'], $result['pages'], $filters); ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

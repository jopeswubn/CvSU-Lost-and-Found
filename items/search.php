<?php
// items/search.php - search, filter, sort and paginate all items

require_once __DIR__ . '/../includes/auth_check.php';

list($categories, $locations) = load_lookups($conn);
$zones = $conn->query('SELECT DISTINCT zone FROM locations ORDER BY zone')->fetch_all(MYSQLI_ASSOC);

// ---- Read filters from the URL (GET) ----
$q           = trim($_GET['q'] ?? '');
$type        = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$category_id = (int)($_GET['category'] ?? 0);
$location_id = (int)($_GET['location'] ?? 0);
$zone        = trim($_GET['zone'] ?? '');
$date_from   = trim($_GET['date_from'] ?? '');
$date_to     = trim($_GET['date_to'] ?? '');
$sort        = ($_GET['sort'] ?? 'newest') === 'oldest' ? 'oldest' : 'newest';
$page        = max(1, (int)($_GET['page'] ?? 1));
$per_page    = 9;

// Only accept real dates (YYYY-MM-DD), otherwise ignore the filter
function clean_date($value)
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : '';
}
$date_from = clean_date($date_from);
$date_to   = clean_date($date_to);

// ---- Build the WHERE clause. Values go in $params, never into the SQL text ----
$where  = ['1 = 1'];
$types  = '';
$params = [];

if ($q !== '') {
    $where[] = '(i.item_name LIKE ? OR i.description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}
if ($type !== '')      { $where[] = 'i.report_type = ?'; $types .= 's'; $params[] = $type; }
if ($category_id > 0)  { $where[] = 'i.category_id = ?'; $types .= 'i'; $params[] = $category_id; }
if ($location_id > 0)  { $where[] = 'i.location_id = ?'; $types .= 'i'; $params[] = $location_id; }
if ($zone !== '')      { $where[] = 'l.zone = ?';        $types .= 's'; $params[] = $zone; }
if ($date_from !== '') { $where[] = 'i.date_time >= ?';  $types .= 's'; $params[] = $date_from . ' 00:00:00'; }
if ($date_to !== '')   { $where[] = 'i.date_time <= ?';  $types .= 's'; $params[] = $date_to . ' 23:59:59'; }

$where_sql = implode(' AND ', $where);
$order_dir = ($sort === 'oldest') ? 'ASC' : 'DESC'; // whitelisted value, safe to put in SQL

// ---- Count total results (for pagination) ----
$stmt = $conn->prepare("SELECT COUNT(*) FROM items i JOIN locations l ON l.location_id = i.location_id WHERE $where_sql");
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_items);
$stmt->fetch();
$stmt->close();

$total_pages = max(1, (int)ceil($total_items / $per_page));
$page   = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

// ---- Fetch one page of results with LIMIT / OFFSET ----
$stmt = $conn->prepare("SELECT i.*, c.category_name, l.location_name
    FROM items i
    JOIN categories c ON c.category_id = i.category_id
    JOIN locations l  ON l.location_id = i.location_id
    WHERE $where_sql
    ORDER BY i.date_time $order_dir, i.item_id $order_dir
    LIMIT ? OFFSET ?");
$page_types  = $types . 'ii';
$page_params = array_merge($params, [$per_page, $offset]);
$stmt->bind_param($page_types, ...$page_params);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Keeps filters in pagination links
$query_base = $_GET;
unset($query_base['page']);

$page_title = 'Browse Items';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <h1>Browse lost &amp; found items</h1>
    <span class="muted"><?= (int)$total_items ?> result<?= $total_items === 1 ? '' : 's' ?></span>
</div>

<form method="get" action="" class="card filter-form">
    <div>
        <label for="q">Keyword</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Name or description">
    </div>
    <div>
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All</option>
            <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
            <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
    </div>
    <div>
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All</option>
            <?= select_options($categories, 'category_id', 'category_name', $category_id) ?>
        </select>
    </div>
    <div>
        <label for="location">Location</label>
        <select id="location" name="location">
            <option value="">All</option>
            <?= select_options($locations, 'location_id', 'location_name', $location_id) ?>
        </select>
    </div>
    <div>
        <label for="zone">Zone</label>
        <select id="zone" name="zone">
            <option value="">All</option>
            <?= select_options($zones, 'zone', 'zone', $zone) ?>
        </select>
    </div>
    <div>
        <label for="date_from">From date</label>
        <input type="date" id="date_from" name="date_from" value="<?= e($date_from) ?>">
    </div>
    <div>
        <label for="date_to">To date</label>
        <input type="date" id="date_to" name="date_to" value="<?= e($date_to) ?>">
    </div>
    <div>
        <label for="sort">Sort by</label>
        <select id="sort" name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
        </select>
    </div>
    <div class="btn-group">
        <button type="submit" class="btn">Search</button>
        <a class="btn btn-outline" href="search.php">Reset</a>
    </div>
</form>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <h3>No items found</h3>
        <p>Try different keywords or clear some filters.</p>
    </div>
<?php else: ?>
    <div class="item-grid">
        <?php foreach ($items as $item) { render_item_card($item); } ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="?<?= e(http_build_query($query_base + ['page' => $page - 1])) ?>">&laquo; Prev</a>
            <?php endif; ?>
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="current"><?= $p ?></span>
                <?php else: ?>
                    <a href="?<?= e(http_build_query($query_base + ['page' => $p])) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <a href="?<?= e(http_build_query($query_base + ['page' => $page + 1])) ?>">Next &raquo;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

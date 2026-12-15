<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$errors = [];
$oldCategory = '';
$oldLocation = '';
$oldZone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_category') {
        $oldCategory = trim((string)($_POST['category_name'] ?? ''));
        if ($oldCategory === '' || mb_strlen($oldCategory) > 50) {
            $errors['category_name'] = 'Enter a category name of 1 to 50 characters.';
        } else {
            $stmt = $conn->prepare('SELECT category_id FROM categories WHERE category_name = ?');
            $stmt->bind_param('s', $oldCategory);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($exists) {
                $errors['category_name'] = 'That category already exists.';
            } else {
                $stmt = $conn->prepare('INSERT INTO categories (category_name) VALUES (?)');
                $stmt->bind_param('s', $oldCategory);
                $stmt->execute();
                $stmt->close();
                log_action($conn, (int)$_SESSION['user_id'], 'category_added', 'Added category: ' . $oldCategory);
                set_flash('success', 'Category added.');
                redirect('admin/lookups.php');
            }
        }
    } elseif ($action === 'add_location') {
        $oldLocation = trim((string)($_POST['location_name'] ?? ''));
        $oldZone = trim((string)($_POST['zone'] ?? ''));
        if ($oldLocation === '' || mb_strlen($oldLocation) > 100) {
            $errors['location_name'] = 'Enter a location name of 1 to 100 characters.';
        }
        if ($oldZone === '' || mb_strlen($oldZone) > 50) {
            $errors['zone'] = 'Enter a zone of 1 to 50 characters.';
        }
        if (!$errors) {
            $stmt = $conn->prepare('SELECT location_id FROM locations WHERE location_name = ? AND zone = ?');
            $stmt->bind_param('ss', $oldLocation, $oldZone);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($exists) {
                $errors['location_name'] = 'That location already exists in this zone.';
            } else {
                $stmt = $conn->prepare('INSERT INTO locations (location_name, zone) VALUES (?, ?)');
                $stmt->bind_param('ss', $oldLocation, $oldZone);
                $stmt->execute();
                $stmt->close();
                log_action($conn, (int)$_SESSION['user_id'], 'location_added', 'Added location: ' . $oldLocation . ' (' . $oldZone . ')');
                set_flash('success', 'Location and zone added.');
                redirect('admin/lookups.php');
            }
        }
    } else {
        set_flash('error', 'Choose a valid action.');
        redirect('admin/lookups.php');
    }
}

$categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetch_all(MYSQLI_ASSOC);
$locations = $conn->query('SELECT location_id, location_name, zone FROM locations ORDER BY zone, location_name')->fetch_all(MYSQLI_ASSOC);
$page_title = 'Categories and Locations';
require_once __DIR__ . '/../includes/header.php';
render_admin_nav('lookups');
?>
<h1>Categories, locations, and zones</h1>
<div class="lookup-grid">
  <section class="card lookup-card">
    <h2>Add a category</h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_category">
      <div class="form-group">
        <label for="category_name">Category name</label>
        <input id="category_name" name="category_name" type="text" placeholder="e.g. Accessories" maxlength="50" value="<?= e($oldCategory) ?>" required>
        <?php if (isset($errors['category_name']) && isset($_POST['action']) && $_POST['action'] === 'add_category'): ?><small class="field-error"><?= e($errors['category_name']) ?></small><?php endif; ?>
      </div>
      <button type="submit">Add category</button>
    </form>
    <h3>Existing categories</h3>
    <ul class="lookup-list"><?php foreach ($categories as $category): ?><li><?= e($category['category_name']) ?></li><?php endforeach; ?></ul>
  </section>

  <section class="card lookup-card">
    <h2>Add a location and zone</h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_location">
      <div class="form-group">
        <label for="location_name">Location name</label>
        <input id="location_name" name="location_name" type="text" placeholder="e.g. Student Center" maxlength="100" value="<?= e($oldLocation) ?>" required>
        <?php if (isset($errors['location_name']) && isset($_POST['action']) && $_POST['action'] === 'add_location'): ?><small class="field-error"><?= e($errors['location_name']) ?></small><?php endif; ?>
      </div>
      <div class="form-group">
        <label for="zone">Zone</label>
        <input id="zone" name="zone" type="text" placeholder="e.g. Academic" maxlength="50" value="<?= e($oldZone) ?>" required>
        <?php if (isset($errors['zone'])): ?><small class="field-error"><?= e($errors['zone']) ?></small><?php endif; ?>
      </div>
      <button type="submit">Add location</button>
    </form>
    <h3>Existing locations</h3>
    <ul class="lookup-list"><?php foreach ($locations as $location): ?><li><?= e($location['location_name']) ?><?php if (!empty($location['zone'])): ?> <span class="muted">· <?= e($location['zone']) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
  </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// items/report_lost.php - report an item you LOST

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

list($categories, $locations) = load_lookups($conn);

$errors = [];
$old = ['item_name' => '', 'category_id' => '', 'location_id' => '', 'date_time' => '',
        'description' => '', 'identifying_marks' => '', 'contact_preference' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $default) {
        $old[$field] = trim($_POST[$field] ?? '');
    }

    if (mb_strlen($old['item_name']) < 2 || mb_strlen($old['item_name']) > 100) {
        $errors[] = 'Item name must be between 2 and 100 characters.';
    }
    if (!id_exists($categories, 'category_id', $old['category_id'])) {
        $errors[] = 'Please choose a category.';
    }
    if (!id_exists($locations, 'location_id', $old['location_id'])) {
        $errors[] = 'Please choose where you lost the item.';
    }
    $date_time = parse_datetime_input($old['date_time']);
    if ($date_time === null) {
        $errors[] = 'Please enter a valid date and time that is not in the future.';
    }
    if (mb_strlen($old['description']) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }
    if (mb_strlen($old['contact_preference']) > 100) {
        $errors[] = 'Contact preference must be 100 characters or fewer.';
    }

    if (empty($errors)) {
        $user_id     = (int)$_SESSION['user_id'];
        $category_id = (int)$old['category_id'];
        $location_id = (int)$old['location_id'];

        $stmt = $conn->prepare("INSERT INTO items
            (user_id, category_id, location_id, report_type, item_name, description, identifying_marks,
             date_time, photo_path, status, storage_status, contact_preference, created_at)
            VALUES (?, ?, ?, 'lost', ?, ?, ?, ?, NULL, 'open', NULL, ?, NOW())");
        $stmt->bind_param('iiisssss', $user_id, $category_id, $location_id, $old['item_name'],
            $old['description'], $old['identifying_marks'], $date_time, $old['contact_preference']);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();

        log_action($conn, $user_id, 'report_lost', 'Reported lost item #' . $new_id . ' (' . $old['item_name'] . ').');
        set_flash('success', 'Your lost item has been reported. We hope you find it soon!');
        redirect('items/view.php?id=' . $new_id); // PRG
    }
}

$page_title = 'Report Lost Item';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
    <h1>Report a lost item</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="" data-validate novalidate>
        <div class="form-group">
            <label for="item_name">Item name</label>
            <input type="text" id="item_name" name="item_name" value="<?= e($old['item_name']) ?>" required minlength="2" maxlength="100">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Choose --</option>
                    <?= select_options($categories, 'category_id', 'category_name', $old['category_id']) ?>
                </select>
            </div>
            <div class="form-group">
                <label for="location_id">Where did you lose it?</label>
                <select id="location_id" name="location_id" required>
                    <option value="">-- Choose --</option>
                    <?= select_options($locations, 'location_id', 'location_name', $old['location_id'], 'zone') ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="date_time">Date and time lost</label>
            <input type="datetime-local" id="date_time" name="date_time" value="<?= e($old['date_time']) ?>" max="<?= date('Y-m-d\TH:i') ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" required minlength="10"><?= e($old['description']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="identifying_marks">Identifying marks (optional)</label>
            <textarea id="identifying_marks" name="identifying_marks"><?= e($old['identifying_marks']) ?></textarea>
            <div class="form-hint">Stickers, scratches, engravings, contents, etc.</div>
        </div>
        <div class="form-group">
            <label for="contact_preference">How should finders contact you? (optional)</label>
            <input type="text" id="contact_preference" name="contact_preference" value="<?= e($old['contact_preference']) ?>" maxlength="100" placeholder="e.g. Message me through the app">
        </div>
        <div class="btn-group">
            <button type="submit" class="btn">Submit report</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

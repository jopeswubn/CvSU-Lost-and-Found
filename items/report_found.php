<?php
// items/report_found.php - report an item you FOUND (optional photo upload)

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

list($categories, $locations) = load_lookups($conn);
$storage_options = ['With finder', 'At security office', 'Turned over to admin'];

$errors = [];
$old = ['item_name' => '', 'category_id' => '', 'location_id' => '', 'date_time' => '',
        'description' => '', 'identifying_marks' => '', 'storage_status' => ''];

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
        $errors[] = 'Please choose where you found the item.';
    }
    $date_time = parse_datetime_input($old['date_time']);
    if ($date_time === null) {
        $errors[] = 'Please enter a valid date and time that is not in the future.';
    }
    if (mb_strlen($old['description']) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }
    if (!in_array($old['storage_status'], $storage_options, true)) {
        $errors[] = 'Please choose where the item is being kept.';
    }

    // Only move the uploaded file when everything else is valid
    $photo_name = null;
    if (empty($errors)) {
        require_once __DIR__ . '/../includes/uploadHelper.php';
        [$uploaded, $photo_result] = upload_photo($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if (!$uploaded) {
            $errors[] = $photo_result;
            $photo_name = null;
        } else {
            $photo_name = $photo_result;
        }
    }

    if (empty($errors)) {
        $user_id     = (int)$_SESSION['user_id'];
        $category_id = (int)$old['category_id'];
        $location_id = (int)$old['location_id'];

        $stmt = $conn->prepare("INSERT INTO items
            (user_id, category_id, location_id, report_type, item_name, description, identifying_marks,
             date_time, photo_path, status, storage_status, contact_preference, created_at)
            VALUES (?, ?, ?, 'found', ?, ?, ?, ?, ?, 'open', ?, NULL, NOW())");
        $stmt->bind_param('iiisssssss', $user_id, $category_id, $location_id, $old['item_name'],
            $old['description'], $old['identifying_marks'], $date_time, $photo_name, $old['storage_status']);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();

        log_action($conn, $user_id, 'report_found', 'Reported found item #' . $new_id . ' (' . $old['item_name'] . ').');
        set_flash('success', 'Thank you! Your found item has been reported.');
        redirect('items/view.php?id=' . $new_id); // PRG
    }
}

$page_title = 'Report Found Item';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
    <h1>Report a found item</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data" data-validate novalidate>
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
                <label for="location_id">Where did you find it?</label>
                <select id="location_id" name="location_id" required>
                    <option value="">-- Choose --</option>
                    <?= select_options($locations, 'location_id', 'location_name', $old['location_id'], 'zone') ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="date_time">Date and time found</label>
                <input type="datetime-local" id="date_time" name="date_time" value="<?= e($old['date_time']) ?>" max="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
            <div class="form-group">
                <label for="storage_status">Where is the item now?</label>
                <select id="storage_status" name="storage_status" required>
                    <option value="">-- Choose --</option>
                    <?php foreach ($storage_options as $option): ?>
                        <option value="<?= e($option) ?>" <?= $old['storage_status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" required minlength="10"><?= e($old['description']) ?></textarea>
            <div class="form-hint">Keep this general (type, color, brand). It is visible to everyone.</div>
        </div>
        <div class="form-group">
            <label for="identifying_marks">Identifying marks (optional)</label>
            <textarea id="identifying_marks" name="identifying_marks"><?= e($old['identifying_marks']) ?></textarea>
            <div class="form-hint">Unique details only the owner would know. These stay hidden from the public and are used to verify claims.</div>
        </div>
        <div class="form-group">
            <label for="photo">Photo (optional)</label>
            <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-photo>
            <div class="form-hint">JPG or PNG, up to 2MB.</div>
            <img id="photoPreview" class="photo-preview" alt="Photo preview" style="display:none;">
        </div>
        <div class="btn-group">
            <button type="submit" class="btn">Submit report</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

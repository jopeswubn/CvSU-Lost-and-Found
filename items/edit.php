<?php
// items/edit.php - edit an item you reported (works for both lost and found)

require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$item_id = (int)($_GET['id'] ?? $_POST['item_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

// Load the item ONLY if it belongs to the logged-in user
$stmt = $conn->prepare('SELECT * FROM items WHERE item_id = ? AND user_id = ?');
$stmt->bind_param('ii', $item_id, $user_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    set_flash('error', 'You can only edit your own reports.');
    redirect('items/search.php');
}
if (in_array($item['status'], ['claimed', 'returned'], true)) {
    set_flash('error', 'This item is already resolved and can no longer be edited.');
    redirect('items/view.php?id=' . $item_id);
}

list($categories, $locations) = load_lookups($conn);
$storage_options = ['With finder', 'At security office', 'Turned over to admin'];
$is_found = ($item['report_type'] === 'found');

$errors = [];
$old = [
    'item_name'          => $item['item_name'],
    'category_id'        => $item['category_id'],
    'location_id'        => $item['location_id'],
    'date_time'          => date('Y-m-d\TH:i', strtotime($item['date_time'])),
    'description'        => $item['description'],
    'identifying_marks'  => (string)$item['identifying_marks'],
    'storage_status'     => (string)$item['storage_status'],
    'contact_preference' => (string)$item['contact_preference'],
];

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
        $errors[] = 'Please choose a location.';
    }
    $date_time = parse_datetime_input($old['date_time']);
    if ($date_time === null) {
        $errors[] = 'Please enter a valid date and time that is not in the future.';
    }
    if (mb_strlen($old['description']) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }
    if ($is_found && !in_array($old['storage_status'], $storage_options, true)) {
        $errors[] = 'Please choose where the item is being kept.';
    }
    if (!$is_found && mb_strlen($old['contact_preference']) > 100) {
        $errors[] = 'Contact preference must be 100 characters or fewer.';
    }

    $photo_path = $item['photo_path'];
    $new_photo  = null;
    if (empty($errors) && $is_found) {
        $new_photo = handle_photo_upload($_FILES['photo'] ?? null, $errors);
    }

    if (empty($errors)) {
        if ($new_photo !== null) {
            delete_photo($item['photo_path']); // remove the old file
            $photo_path = $new_photo;
        }
        $category_id = (int)$old['category_id'];
        $location_id = (int)$old['location_id'];
        $storage     = $is_found ? $old['storage_status'] : null;
        $contact     = $is_found ? null : $old['contact_preference'];

        $stmt = $conn->prepare('UPDATE items SET category_id = ?, location_id = ?, item_name = ?, description = ?,
            identifying_marks = ?, date_time = ?, photo_path = ?, storage_status = ?, contact_preference = ?
            WHERE item_id = ? AND user_id = ?');
        $stmt->bind_param('iisssssssii', $category_id, $location_id, $old['item_name'], $old['description'],
            $old['identifying_marks'], $date_time, $photo_path, $storage, $contact, $item_id, $user_id);
        $stmt->execute();
        $stmt->close();

        log_action($conn, $user_id, 'item_edited', 'Edited item #' . $item_id . ' (' . $old['item_name'] . ').');
        set_flash('success', 'Your report has been updated.');
        redirect('items/view.php?id=' . $item_id); // PRG
    }
}

$page_title = 'Edit Item';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
    <h1>Edit <?= e($item['report_type']) ?> item</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data" data-validate novalidate>
        <input type="hidden" name="item_id" value="<?= (int)$item_id ?>">
        <div class="form-group">
            <label for="item_name">Item name</label>
            <input type="text" id="item_name" name="item_name" value="<?= e($old['item_name']) ?>" required minlength="2" maxlength="100">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <?= select_options($categories, 'category_id', 'category_name', $old['category_id']) ?>
                </select>
            </div>
            <div class="form-group">
                <label for="location_id">Location</label>
                <select id="location_id" name="location_id" required>
                    <?= select_options($locations, 'location_id', 'location_name', $old['location_id'], 'zone') ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="date_time">Date and time</label>
            <input type="datetime-local" id="date_time" name="date_time" value="<?= e($old['date_time']) ?>" max="<?= date('Y-m-d\TH:i') ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" required minlength="10"><?= e($old['description']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="identifying_marks">Identifying marks</label>
            <textarea id="identifying_marks" name="identifying_marks"><?= e($old['identifying_marks']) ?></textarea>
        </div>

        <?php if ($is_found): ?>
            <div class="form-group">
                <label for="storage_status">Where is the item now?</label>
                <select id="storage_status" name="storage_status" required>
                    <?php foreach ($storage_options as $option): ?>
                        <option value="<?= e($option) ?>" <?= $old['storage_status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="photo">Replace photo (optional)</label>
                <?php if ($item['photo_path']): ?>
                    <img class="photo-preview" src="<?= e(photo_url($item['photo_path'])) ?>" alt="Current photo" style="display:block;margin-bottom:8px;">
                <?php endif; ?>
                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-photo>
                <div class="form-hint">JPG or PNG, up to 2MB. Leave empty to keep the current photo.</div>
                <img id="photoPreview" class="photo-preview" alt="New photo preview" style="display:none;">
            </div>
        <?php else: ?>
            <div class="form-group">
                <label for="contact_preference">Contact preference</label>
                <input type="text" id="contact_preference" name="contact_preference" value="<?= e($old['contact_preference']) ?>" maxlength="100">
            </div>
        <?php endif; ?>

        <div class="btn-group">
            <button type="submit" class="btn">Save changes</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item_id ?>">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

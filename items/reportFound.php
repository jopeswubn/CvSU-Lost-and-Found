<?php
// Report an item the user found and optionally upload its photo.

require_once __DIR__ . '/../includes/authCheck.php';
require_once __DIR__ . '/../includes/reportHelpers.php';
require_login();

list($categories, $locations) = load_lookups($conn);
$storage_options = ['With finder', 'At security office', 'Turned over to admin'];

$errors = [];
$old = ['item_name' => '', 'category_id' => '', 'location_id' => '', 'date_time' => '',
        'description' => '', 'identifying_marks' => '', 'storage_status' => '',
        'storage_status_other' => '', 'location_other' => '',
        'category_other' => '', 'item_color' => '', 'item_color_other' => '', 'claim_verification' => 'admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $default) {
        $old[$field] = trim($_POST[$field] ?? '');
    }

    if (mb_strlen($old['item_name']) < 2 || mb_strlen($old['item_name']) > 100) {
        $errors['item_name'] = 'Item name must be between 2 and 100 characters.';
    }
    if ($old['category_id'] === 'other') {
        if (mb_strlen($old['category_other']) < 1 || mb_strlen($old['category_other']) > 50) {
            $errors['category_other'] = 'Enter a category of 1 to 50 characters.';
        }
    } elseif (!id_exists($categories, 'category_id', $old['category_id'])) {
        $errors['category_id'] = 'Please choose a category.';
    }
    if ($old['location_id'] === 'other') {
        if (mb_strlen($old['location_other']) < 1 || mb_strlen($old['location_other']) > 100) {
            $errors['location_other'] = 'Enter a location of 1 to 100 characters.';
        }
    } elseif (!id_exists($locations, 'location_id', $old['location_id'])) {
        $errors['location_id'] = 'Please choose where you found the item.';
    }
    $date_time = parse_datetime_input($old['date_time']);
    if ($date_time === null) {
        $errors['date_time'] = 'Please enter a valid date and time that is not in the future.';
    }
    if (mb_strlen($old['description']) < 10) {
        $errors['description'] = 'Description must be at least 10 characters.';
    }
    if ($old['storage_status'] === 'other') {
        if (mb_strlen($old['storage_status_other']) < 1 || mb_strlen($old['storage_status_other']) > 100) {
            $errors['storage_status_other'] = 'Enter pickup details of 1 to 100 characters.';
        }
    } elseif (!in_array($old['storage_status'], $storage_options, true)) {
        $errors['storage_status'] = 'Please choose where the item is being kept.';
    }
    $item_color = rpt_color_value($old);
    if ($old['item_color'] !== '' && $old['item_color'] !== 'other' && !in_array($old['item_color'], rpt_color_options(), true)) {
        $errors['item_color'] = 'Choose a color or select Other.';
    } elseif ($old['item_color'] === 'other' && $item_color === '') {
        $errors['item_color'] = 'Enter a color.';
    } elseif (mb_strlen($item_color) > 50) {
        $errors['item_color'] = 'Color must be 50 characters or fewer.';
    }
    if (!in_array($old['claim_verification'], ['admin', 'finder'], true)) {
        $errors['claim_verification'] = 'Choose who will verify ownership claims.';
    }

    // Only move the uploaded file when everything else is valid
    $photo_name = null;
    if (empty($errors)) {
        require_once __DIR__ . '/../includes/uploadHelper.php';
        [$uploaded, $photo_result] = upload_photo($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if (!$uploaded) {
            $errors['photo'] = $photo_result;
            $photo_name = null;
        } else {
            $photo_name = $photo_result;
        }
    }

    if (empty($errors)) {
        $user_id     = (int)$_SESSION['user_id'];
        $storage_status = $old['storage_status'] === 'other' ? $old['storage_status_other'] : $old['storage_status'];

        try {
            $conn->begin_transaction();
            $category_id = rpt_resolve_category($conn, $old['category_id'], $old['category_other'], $categories);
            $location_id = rpt_resolve_location($conn, $old['location_id'], $old['location_other'], $locations);
            $stmt = $conn->prepare("INSERT INTO items
                (user_id, category_id, location_id, report_type, item_name, item_color, description, identifying_marks,
                 date_time, photo_path, status, storage_status, contact_preference, claim_verification, created_at)
                VALUES (?, ?, ?, 'found', ?, ?, ?, ?, ?, ?, 'open', ?, NULL, ?, NOW())");
            $stmt->bind_param('iiissssssss', $user_id, $category_id, $location_id, $old['item_name'],
                $item_color, $old['description'], $old['identifying_marks'], $date_time,
                $photo_name, $storage_status, $old['claim_verification']);
            $stmt->execute();
            $new_id = $stmt->insert_id;
            $stmt->close();

            rpt_notify_item_matches($conn, $new_id);
            log_action($conn, $user_id, 'report_found', 'Reported found item #' . $new_id . ' (' . $old['item_name'] . ').');
            $conn->commit();
            set_flash('success', 'Thank you! Your found item has been reported.');
            redirect('items/view.php?id=' . $new_id); // PRG
        } catch (Throwable $ex) {
            $conn->rollback();
            if ($photo_name) delete_photo($photo_name);
            error_log('report_found: ' . $ex->getMessage());
            $errors['general'] = 'Your report could not be saved. Please try again.';
        }
    }
}

$page_title = 'Report Found Item';
$type = 'found';
$lookups = ['categories' => $categories, 'locations' => $locations];
$form_action = BASE_URL . '/items/reportFound.php';
$cancel_url = BASE_URL . '/index.php';
$submit_label = 'Submit found report';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="form-card">
    <h1>Report a found item</h1>
    <p class="hint">Provide item details and choose who will verify ownership claims.</p>
    <?php require __DIR__ . '/../includes/itemForm.php'; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

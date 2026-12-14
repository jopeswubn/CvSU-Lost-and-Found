<?php
function rpt_flash($type, $message) {
    set_flash($message, $type);
}
function rpt_format_dt($value) {
    return format_dt($value);
}
function rpt_badge($status) {
    return status_badge($status);
}
function rpt_photo_url($photo) {
    if (!$photo) return BASE_URL . '/assets/images/placeholder.svg';
    return BASE_URL . '/uploads/' . rawurlencode(basename($photo));
}
function rpt_delete_photo($photo) {
    if (!$photo) return;
    $path = UPLOAD_DIR . basename($photo);
    if (is_file($path)) unlink($path);
}
function rpt_lookups(mysqli $conn) {
    list($categories, $locations) = load_lookups($conn);
    return ['categories' => $categories, 'locations' => $locations];
}
function rpt_collect() {
    $fields = ['item_name', 'category_id', 'location_id', 'date_time', 'description',
               'identifying_marks', 'storage_status', 'contact_preference'];
    $old = [];
    foreach ($fields as $field) $old[$field] = trim((string)($_POST[$field] ?? ''));
    return $old;
}
function rpt_validate(mysqli $conn, $type, array $old, &$dateTime) {
    $errors = [];
    if (mb_strlen($old['item_name']) < 2 || mb_strlen($old['item_name']) > 100) {
        $errors['item_name'] = 'Item name must be between 2 and 100 characters.';
    }
    list($categories, $locations) = load_lookups($conn);
    if (!id_exists($categories, 'category_id', $old['category_id'])) $errors['category'] = 'Please choose a category.';
    if (!id_exists($locations, 'location_id', $old['location_id'])) $errors['location'] = 'Please choose a location.';
    $dateTime = parse_datetime_input($old['date_time']);
    if ($dateTime === null) $errors['date_time'] = 'Please enter a valid date and time that is not in the future.';
    if (mb_strlen($old['description']) < 10) $errors['description'] = 'Description must be at least 10 characters.';
    if ($type === 'found' && $old['storage_status'] === '') $errors['storage_status'] = 'Please choose where the item is being kept.';
    if (mb_strlen($old['contact_preference']) > 100) $errors['contact_preference'] = 'Contact preference must be 100 characters or fewer.';
    return $errors;
}
function rpt_photo_upload($fieldName, array &$errors) {
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    require_once __DIR__ . '/uploadHelper.php';
    [$ok, $result] = upload_photo($_FILES[$fieldName]);
    if (!$ok) {
        $errors['photo'] = $result;
        return null;
    }
    return $result;
}
function rpt_log($action, $details) {
    log_action($GLOBALS['conn'], $_SESSION['user_id'], $action, $details);
}

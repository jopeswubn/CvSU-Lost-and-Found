<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/report_helpers.php';
require_login();

$user_id = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? $_POST['item_id'] ?? 0);

// Ownership is part of the query: someone else's id simply returns no row.
$stmt = $conn->prepare("SELECT * FROM items WHERE item_id = ? AND user_id = ?");
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    rpt_flash('error', 'Item not found, or you do not have permission to edit it.');
    redirect('index.php');
}
if (in_array($item['status'], ['claimed', 'returned'], true)) {
    rpt_flash('error', 'This item can no longer be edited because it has been claimed or returned.');
    redirect('items/view.php?id=' . $id);
}

$type = $item['report_type'];
$page_title = 'Edit ' . ($type === 'found' ? 'Found' : 'Lost') . ' Item';
$lookups = rpt_lookups($conn);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = rpt_collect();
    $dt = null;
    $errors = rpt_validate($conn, $type, $old, $dt);

    $new_photo = null;
    if (!$errors) {
        $new_photo = rpt_photo_upload('photo', $errors);
    }

    if (!$errors) {
        try {
            $conn->begin_transaction();
            $cat = rpt_resolve_category($conn, $old['category_id'], $old['category_other'], $lookups['categories']);
            $loc = rpt_resolve_location($conn, $old['location_id'], $old['location_other'], $lookups['locations']);
            $marks = ($old['identifying_marks'] !== '') ? $old['identifying_marks'] : null;
            $color = rpt_color_value($old);

            if ($type === 'found') {
                $storage = $old['storage_status'] === 'other' ? $old['storage_status_other'] : $old['storage_status'];
                $photo = $new_photo ?? $item['photo_path'];
                $contact = null;
            } else {
                $storage = null;
                $photo = $new_photo ?? $item['photo_path'];
                $contact = ($old['contact_preference'] !== '') ? $old['contact_preference'] : null;
            }

            $stmt = $conn->prepare(
                "UPDATE items
                    SET category_id = ?, location_id = ?, item_name = ?, description = ?,
                        identifying_marks = ?, date_time = ?, storage_status = ?,
                        photo_path = ?, contact_preference = ?, item_color = ?,
                        claim_verification = ?
                  WHERE item_id = ? AND user_id = ?"
            );
            $verification = $type === 'found' ? $old['claim_verification'] : 'admin';
            $stmt->bind_param('iisssssssssii', $cat, $loc, $old['item_name'], $old['description'],
                              $marks, $dt, $storage, $photo, $contact, $color,
                              $verification, $id, $user_id);
            $stmt->execute();
            $stmt->close();

            rpt_log('item_edited', "Item #$id edited");
            $conn->commit();
            if ($new_photo !== null) {
                rpt_delete_photo($item['photo_path']);   // remove the replaced file
            }

            rpt_flash('success', 'Your report was updated.');
            redirect('items/view.php?id=' . $id);        // PRG
        } catch (Throwable $ex) {
            $conn->rollback();
            rpt_delete_photo($new_photo);
            error_log('items/edit: ' . $ex->getMessage());
            $errors['general'] = 'Could not update the report. Please try again.';
        }
    }
} else {
    $old = [
        'item_name'          => $item['item_name'] ?? '',
        'category_id'        => (string)$item['category_id'],
        'category_other'     => '',
        'location_id'        => (string)$item['location_id'],
        'date_time'          => $item['date_time'] ? date('Y-m-d\TH:i', strtotime($item['date_time'])) : '',
        'description'        => $item['description'] ?? '',
        'identifying_marks'  => $item['identifying_marks'] ?? '',
        'storage_status'     => in_array($item['storage_status'], ['With finder', 'At security office', 'Turned over to admin'], true) ? $item['storage_status'] : ($item['storage_status'] ? 'other' : ''),
        'storage_status_other' => in_array($item['storage_status'], ['With finder', 'At security office', 'Turned over to admin'], true) ? '' : ($item['storage_status'] ?? ''),
        'contact_preference' => $item['contact_preference'] ?? '',
        'item_color'         => in_array($item['item_color'], rpt_color_options(), true) ? $item['item_color'] : ($item['item_color'] ? 'other' : ''),
        'item_color_other'   => in_array($item['item_color'], rpt_color_options(), true) ? '' : ($item['item_color'] ?? ''),
        'location_other'     => '',
        'claim_verification' => $item['claim_verification'] ?? 'admin',
    ];
}

include __DIR__ . '/../includes/header.php';
$form_action = BASE_URL . '/items/edit.php?id=' . $id;
$submit_label = 'Save Changes';
$cancel_url = BASE_URL . '/items/view.php?id=' . $id;
$existing_photo = $item['photo_path'];
$item_id = $id;
?>
<section class="form-card">
  <h1><?= e($page_title) ?></h1>
  <?php include __DIR__ . '/../includes/item_form.php'; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>

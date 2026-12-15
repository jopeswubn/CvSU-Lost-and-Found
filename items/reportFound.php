<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/report_helpers.php';
require_login();

$type = 'found';
$page_title = 'Report a Found Item';
$lookups = rpt_lookups($conn);
$old = rpt_collect();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dt = null;
    $errors = rpt_validate($conn, $type, $old, $dt);

    $photo = null;
    if (!$errors) {                                   // only touch the disk when the text is valid
        $photo = rpt_photo_upload('photo', $errors);
    }

    if (!$errors) {
        try {
            $user_id = (int)$_SESSION['user_id'];
            $cat = (int)$old['category_id'];
            $loc = (int)$old['location_id'];
            $marks = ($old['identifying_marks'] !== '') ? $old['identifying_marks'] : null;

            $stmt = $conn->prepare(
                "INSERT INTO items (user_id, category_id, location_id, report_type, item_name, description,
                                    identifying_marks, date_time, photo_path, status, storage_status,
                                    contact_preference, created_at)
                 VALUES (?, ?, ?, 'found', ?, ?, ?, ?, ?, 'open', ?, NULL, NOW())"
            );
            $stmt->bind_param('iiissssss', $user_id, $cat, $loc, $old['item_name'],
                              $old['description'], $marks, $dt, $photo, $old['storage_status']);
            $stmt->execute();
            $new_id = (int)$conn->insert_id;
            $stmt->close();

            rpt_log('report_found', "Found item #$new_id: " . $old['item_name']);
            rpt_flash('success', 'Found item reported successfully. Thank you for helping!');
            redirect('items/view.php?id=' . $new_id);   // PRG
        } catch (mysqli_sql_exception $ex) {
            rpt_delete_photo($photo);                  // no orphan file if the INSERT failed
            $errors['general'] = 'Could not save your report. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
$form_action = BASE_URL . '/items/report_found.php';
$submit_label = 'Submit Found Report';
$cancel_url = BASE_URL . '/index.php';
?>
<section class="form-card">
  <h1>Report a Found Item</h1>
  <p class="hint">Fields marked * are required.</p>
  <?php include __DIR__ . '/../includes/item_form.php'; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>

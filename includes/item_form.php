<?php
$type = $type ?? 'lost';
$lookups = $lookups ?? rpt_lookups($GLOBALS['conn']);
$errors = $errors ?? [];
$old = $old ?? [];
$form_action = $form_action ?? '';
$submit_label = $submit_label ?? 'Submit Report';
$cancel_url = $cancel_url ?? BASE_URL . '/items/search.php';
$existing_photo = $existing_photo ?? null;
?>
<?php if ($errors): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>
<form method="post" action="<?= e($form_action) ?>" enctype="multipart/form-data" novalidate>
  <div class="form-group">
    <label for="item_name">Item name</label>
    <input id="item_name" name="item_name" type="text" required minlength="2" maxlength="100" value="<?= e($old['item_name'] ?? '') ?>">
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" required>
        <option value="">-- Choose --</option>
        <?= select_options($lookups['categories'], 'category_id', 'category_name', $old['category_id'] ?? '') ?>
      </select>
    </div>
    <div class="form-group">
      <label for="location_id">Location</label>
      <select id="location_id" name="location_id" required>
        <option value="">-- Choose --</option>
        <?= select_options($lookups['locations'], 'location_id', 'location_name', $old['location_id'] ?? '', 'zone') ?>
      </select>
    </div>
  </div>
  <div class="form-group">
    <label for="date_time">Date and time</label>
    <input id="date_time" name="date_time" type="datetime-local" required max="<?= date('Y-m-d\TH:i') ?>" value="<?= e($old['date_time'] ?? '') ?>">
  </div>
  <div class="form-group">
    <label for="description">Description</label>
    <textarea id="description" name="description" required minlength="10"><?= e($old['description'] ?? '') ?></textarea>
  </div>
  <div class="form-group">
    <label for="identifying_marks">Identifying marks</label>
    <textarea id="identifying_marks" name="identifying_marks"><?= e($old['identifying_marks'] ?? '') ?></textarea>
  </div>
  <?php if ($type === 'found'): ?>
    <div class="form-group">
      <label for="storage_status">Where is the item now?</label>
      <select id="storage_status" name="storage_status" required>
        <option value="">-- Choose --</option>
        <?php foreach (['With finder', 'At security office', 'Turned over to admin'] as $option): ?>
          <option value="<?= e($option) ?>" <?= ($old['storage_status'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php else: ?>
    <div class="form-group">
      <label for="contact_preference">How should finders contact you?</label>
      <input id="contact_preference" name="contact_preference" type="text" maxlength="100" value="<?= e($old['contact_preference'] ?? '') ?>">
    </div>
  <?php endif; ?>
  <div class="form-group">
    <label for="photo">Photo</label>
    <?php if ($existing_photo): ?><p class="muted">Current photo: <?= e(basename($existing_photo)) ?></p><?php endif; ?>
    <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
  </div>
  <div class="btn-group">
    <button type="submit" class="btn"><?= e($submit_label) ?></button>
    <a class="btn btn-outline" href="<?= e($cancel_url) ?>">Cancel</a>
  </div>
</form>

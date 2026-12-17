<?php
$type = $type ?? 'lost';
$lookups = $lookups ?? rpt_lookups($GLOBALS['conn']);
$errors = $errors ?? [];
$old = $old ?? [];
$form_action = $form_action ?? '';
$submit_label = $submit_label ?? 'Submit Report';
$cancel_url = $cancel_url ?? BASE_URL . '/items/search.php';
$existing_photo = $existing_photo ?? null;
$show_photo = in_array($type, ['lost', 'found'], true) || $existing_photo || $submit_label === 'Save Changes';
$colorOptions = rpt_color_options();
$savedColor = $old['item_color'] ?? '';
$colorChoice = in_array($savedColor, $colorOptions, true) ? $savedColor : ($savedColor === '' ? '' : 'other');
$customColor = $old['item_color_other'] ?? ($colorChoice === 'other' ? $savedColor : '');
?>
<?php if ($errors): ?>
  <?php if (isset($errors['general'])): ?><div class="alert alert-error"><?= e($errors['general']) ?></div><?php endif; ?>
  <?php if (isset($errors[0])): ?><div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<?php endif; ?>
<form method="post" action="<?= e($form_action) ?>" enctype="multipart/form-data" novalidate>
  <div class="form-group">
    <label for="item_name">Item name</label>
    <input id="item_name" name="item_name" type="text" placeholder="e.g. Blue water bottle" required minlength="2" maxlength="100" value="<?= e($old['item_name'] ?? '') ?>">
    <?php if (isset($errors['item_name'])): ?><small class="field-error"><?= e($errors['item_name']) ?></small><?php endif; ?>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" data-searchable data-other-target="category-other-wrap" required>
        <option value="">-- Choose --</option>
        <?= select_options($lookups['categories'], 'category_id', 'category_name', $old['category_id'] ?? '') ?>
        <option value="other" <?= ($old['category_id'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
      </select>
      <?php if (isset($errors['category_id'])): ?><small class="field-error"><?= e($errors['category_id']) ?></small><?php endif; ?>
      <div class="form-group item-other-field" id="category-other-wrap" hidden>
        <label for="category_other">Add a shared category</label>
        <input id="category_other" name="category_other" type="text" maxlength="50" placeholder="Type the specific category" value="<?= e($old['category_other'] ?? '') ?>">
        <?php if (isset($errors['category_other'])): ?><small class="field-error"><?= e($errors['category_other']) ?></small><?php endif; ?>
      </div>
    </div>
    <div class="form-group">
      <label for="location_id">Location</label>
      <select id="location_id" name="location_id" data-searchable data-other-target="location-other-wrap" required>
        <option value="">-- Choose --</option>
        <?= select_options($lookups['locations'], 'location_id', 'location_name', $old['location_id'] ?? '') ?>
        <option value="other" <?= ($old['location_id'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
      </select>
      <?php if (isset($errors['location_id'])): ?><small class="field-error"><?= e($errors['location_id']) ?></small><?php endif; ?>
      <div class="form-group item-other-field" id="location-other-wrap" hidden>
        <label for="location_other">Add a shared location</label>
        <input id="location_other" name="location_other" type="text" maxlength="100" placeholder="Type the specific campus location" value="<?= e($old['location_other'] ?? '') ?>">
        <?php if (isset($errors['location_other'])): ?><small class="field-error"><?= e($errors['location_other']) ?></small><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="form-group">
    <label for="date_time">Date and time</label>
    <input id="date_time" name="date_time" type="datetime-local" required max="<?= date('Y-m-d\TH:i') ?>" value="<?= e($old['date_time'] ?? '') ?>">
    <?php if (isset($errors['date_time'])): ?><small class="field-error"><?= e($errors['date_time']) ?></small><?php endif; ?>
  </div>
  <div class="form-group">
    <label for="description">Description</label>
    <textarea id="description" name="description" placeholder="Describe the item without revealing private identifying details." required minlength="10"><?= e($old['description'] ?? '') ?></textarea>
    <?php if (isset($errors['description'])): ?><small class="field-error"><?= e($errors['description']) ?></small><?php endif; ?>
  </div>
  <div class="form-group">
    <label for="item_color">Color (optional)</label>
    <select id="item_color" name="item_color" data-searchable data-other-target="color-other-wrap">
      <option value="">-- Choose a color --</option>
      <?php foreach ($colorOptions as $color): ?>
        <option value="<?= e($color) ?>" <?= $colorChoice === $color ? 'selected' : '' ?>><?= e($color) ?></option>
      <?php endforeach; ?>
      <option value="other" <?= $colorChoice === 'other' ? 'selected' : '' ?>>Other</option>
    </select>
    <div class="form-group item-other-field" id="color-other-wrap" hidden>
      <label for="item_color_other">Enter another color</label>
      <input id="item_color_other" name="item_color_other" type="text" maxlength="50" placeholder="Type the color" value="<?= e($customColor) ?>">
    </div>
    <?php if (isset($errors['item_color'])): ?><small class="field-error"><?= e($errors['item_color']) ?></small><?php endif; ?>
  </div>
  <div class="form-group">
    <label for="identifying_marks">Identifying marks</label>
    <textarea id="identifying_marks" name="identifying_marks" placeholder="Stickers, scratches, engravings, or other unique details."><?= e($old['identifying_marks'] ?? '') ?></textarea>
  </div>
  <?php if ($type === 'found'): ?>
    <div class="form-group">
      <label for="storage_status">Where is the item now?</label>
      <select id="storage_status" name="storage_status" data-other-target="storage-other-wrap" required>
        <option value="">-- Choose --</option>
        <?php foreach (['With finder', 'At security office', 'Turned over to admin'] as $option): ?>
          <option value="<?= e($option) ?>" <?= ($old['storage_status'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
        <option value="other" <?= ($old['storage_status'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
      </select>
      <?php if (isset($errors['storage_status'])): ?><small class="field-error"><?= e($errors['storage_status']) ?></small><?php endif; ?>
      <div class="form-group item-other-field" id="storage-other-wrap" hidden>
        <label for="storage_status_other">Enter pickup details</label>
        <input id="storage_status_other" name="storage_status_other" type="text" maxlength="100" placeholder="Where can the owner pick it up?" value="<?= e($old['storage_status_other'] ?? '') ?>">
        <?php if (isset($errors['storage_status_other'])): ?><small class="field-error"><?= e($errors['storage_status_other']) ?></small><?php endif; ?>
      </div>
    </div>
    <div class="form-group">
      <label for="claim_verification">Who should verify ownership claims?</label>
      <select id="claim_verification" name="claim_verification" required>
        <option value="admin" <?= ($old['claim_verification'] ?? 'admin') === 'admin' ? 'selected' : '' ?>>An administrator</option>
        <option value="finder" <?= ($old['claim_verification'] ?? '') === 'finder' ? 'selected' : '' ?>>I will verify as the finder</option>
      </select>
      <?php if (isset($errors['claim_verification'])): ?><small class="field-error"><?= e($errors['claim_verification']) ?></small><?php endif; ?>
      <small class="form-hint">The claimant confirms receipt after a claim is approved.</small>
    </div>
  <?php else: ?>
    <div class="form-group">
      <label for="contact_preference">How should finders contact you?</label>
      <input id="contact_preference" name="contact_preference" type="text" maxlength="100" placeholder="e.g. Contact me through the app" value="<?= e($old['contact_preference'] ?? '') ?>">
      <?php if (isset($errors['contact_preference'])): ?><small class="field-error"><?= e($errors['contact_preference']) ?></small><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($show_photo): ?>
    <div class="form-group">
      <label for="photo">Photo (optional)</label>
      <?php if ($existing_photo): ?><p class="muted">Current photo: <?= e(basename($existing_photo)) ?></p><?php endif; ?>
      <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">
      <?php if (isset($errors['photo'])): ?><small class="field-error"><?= e($errors['photo']) ?></small><?php endif; ?>
    </div>
  <?php endif; ?>
  <div class="btn-group">
    <button type="submit" class="btn"><?= e($submit_label) ?></button>
    <a class="btn btn-outline" href="<?= e($cancel_url) ?>">Cancel</a>
  </div>
</form>

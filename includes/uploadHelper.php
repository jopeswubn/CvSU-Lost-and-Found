<?php
// Checks file type + size, makes a unique name, saves to /uploads. Returns [true, filename] or [false, error].
function upload_photo(array $file, int $maxBytes = 2097152): array {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return [true, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [false, 'Upload failed. Try again.'];
    if ($file['size'] > $maxBytes) return [false, 'Photo must be 2MB or smaller.'];
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) return [false, 'Only JPG, PNG, WEBP or GIF photos are allowed.'];
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = bin2hex(random_bytes(8)) . '_' . time() . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) return [false, 'Could not save the photo.'];
    return [true, $name];
}
function delete_photo(?string $name) {
    if ($name && is_file(UPLOAD_DIR . basename($name))) @unlink(UPLOAD_DIR . basename($name));
}

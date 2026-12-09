<?php
// includes/auth_check.php
// Starts the session, loads the DB, and provides helper functions used everywhere.
// Protected pages call require_login() or require_admin() at the very top.

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Output & navigation helpers ---------- */

// Escape any dynamic value before printing it in HTML (XSS prevention)
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

// Flash messages: stored in the session, shown once after a redirect (PRG pattern)
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ---------- Authentication & roles ---------- */

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function is_admin()
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function require_login()
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('auth/login.php');
    }
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'You do not have permission to access that page.');
        redirect('index.php');
    }
}

/* ---------- Database helpers ---------- */

// Writes one row to audit_logs
function log_action($conn, $user_id, $action, $details)
{
    $stmt = $conn->prepare('INSERT INTO audit_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->bind_param('iss', $user_id, $action, $details);
    $stmt->execute();
    $stmt->close();
}

// Creates one in-app notification
function add_notification($conn, $user_id, $claim_id, $message)
{
    $message = mb_substr($message, 0, 255);
    $stmt = $conn->prepare('INSERT INTO notifications (user_id, claim_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())');
    $stmt->bind_param('iis', $user_id, $claim_id, $message);
    $stmt->execute();
    $stmt->close();
}

// Notifies every admin, except the user ids listed in $skip_ids
function notify_admins($conn, $claim_id, $message, $skip_ids = [])
{
    $admin_ids = [];
    $result = $conn->query("SELECT user_id FROM users WHERE role = 'admin'");
    while ($row = $result->fetch_assoc()) {
        $admin_ids[] = (int)$row['user_id'];
    }
    foreach ($admin_ids as $admin_id) {
        if (!in_array($admin_id, $skip_ids, true)) {
            add_notification($conn, $admin_id, $claim_id, $message);
        }
    }
}

// Returns [categories, locations] arrays for dropdowns
function load_lookups($conn)
{
    $categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetch_all(MYSQLI_ASSOC);
    $locations  = $conn->query('SELECT location_id, location_name, zone FROM locations ORDER BY location_name')->fetch_all(MYSQLI_ASSOC);
    return [$categories, $locations];
}

// Builds <option> tags for a dropdown
function select_options($rows, $id_key, $label_key, $selected = '', $extra_key = '')
{
    $html = '';
    foreach ($rows as $row) {
        $label = $row[$label_key] . ($extra_key !== '' ? ' (' . $row[$extra_key] . ')' : '');
        $is_selected = ((string)$row[$id_key] === (string)$selected) ? ' selected' : '';
        $html .= '<option value="' . e($row[$id_key]) . '"' . $is_selected . '>' . e($label) . '</option>';
    }
    return $html;
}

// True when $id exists in the id column of $rows
function id_exists($rows, $id_key, $id)
{
    foreach ($rows as $row) {
        if ((string)$row[$id_key] === (string)$id) {
            return true;
        }
    }
    return false;
}

/* ---------- Formatting helpers ---------- */

function format_dt($datetime)
{
    return $datetime ? date('M j, Y g:i A', strtotime($datetime)) : '-';
}

// Converts a <input type="datetime-local"> value to a MySQL DATETIME.
// Returns null if invalid or in the future.
function parse_datetime_input($value)
{
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    $errors = DateTime::getLastErrors();
    if (!$dt || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return null;
    }
    if ($dt > new DateTime()) {
        return null;
    }
    return $dt->format('Y-m-d H:i:s');
}

function status_label($status)
{
    $labels = [
        'open' => 'Open',
        'claim_pending' => 'Claim pending',
        'claimed' => 'Claimed',
        'returned' => 'Returned',
        'unclaimed' => 'Unclaimed',
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
    return $labels[$status] ?? ucfirst($status);
}

function status_badge($status)
{
    return '<span class="badge badge-' . e(str_replace('_', '-', $status)) . '">' . e(status_label($status)) . '</span>';
}

/* ---------- Photo upload helpers ---------- */

function photo_url($photo_path)
{
    if ($photo_path) {
        return UPLOAD_URL . rawurlencode($photo_path);
    }
    return BASE_URL . '/assets/images/placeholder.svg';
}

function delete_photo($photo_path)
{
    if ($photo_path) {
        $file = UPLOAD_DIR . basename($photo_path);
        if (is_file($file)) {
            unlink($file);
        }
    }
}

// Validates and saves an uploaded photo. Returns the new file name, or null.
// Problems are appended to $errors.
function handle_photo_upload($file, &$errors)
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // photo is optional
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'The photo could not be uploaded. Please try again with a smaller file.';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'The photo must be 2MB or smaller.';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        $errors[] = 'Only JPG, JPEG, and PNG photos are allowed.';
        return null;
    }
    // Check the real file content, not just the extension
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png'], true)) {
        $errors[] = 'The uploaded file is not a valid image.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $new_name = 'item_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $new_name)) {
        $errors[] = 'The photo could not be saved on the server.';
        return null;
    }
    return $new_name;
}

/* ---------- Reusable HTML pieces ---------- */

// One item "card" used on the home page and in search results
function render_item_card($item)
{
    $type_class = $item['report_type'] === 'lost' ? 'tag-lost' : 'tag-found';
    $short_desc = mb_strimwidth($item['description'], 0, 90, '...');
?>
    <article class="item-card">
        <a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item['item_id'] ?>">
            <img src="<?= e(photo_url($item['photo_path'])) ?>" alt="<?= e($item['item_name']) ?>" class="item-card-img">
        </a>
        <div class="item-card-body">
            <div class="item-card-tags">
                <span class="tag <?= $type_class ?>"><?= e(ucfirst($item['report_type'])) ?></span>
                <?= status_badge($item['status']) ?>
            </div>
            <h3><a href="<?= BASE_URL ?>/items/view.php?id=<?= (int)$item['item_id'] ?>"><?= e($item['item_name']) ?></a></h3>
            <p class="muted small"><?= e($item['category_name']) ?> &middot; <?= e($item['location_name']) ?></p>
            <p class="muted small"><?= e(format_dt($item['date_time'])) ?></p>
            <p><?= e($short_desc) ?></p>
        </div>
    </article>
<?php
}

// Sub-navigation shown at the top of every admin page
function render_admin_nav($active)
{
    $links = [
        'dashboard' => 'Dashboard',
        'claims' => 'Claims',
        'items' => 'Items',
        'users' => 'Users',
        'logs' => 'Audit Logs',
    ];
    echo '<nav class="admin-nav">';
    foreach ($links as $key => $label) {
        $class = ($key === $active) ? ' class="active"' : '';
        echo '<a' . $class . ' href="' . BASE_URL . '/admin/' . $key . '.php">' . e($label) . '</a>';
    }
    echo '</nav>';
}

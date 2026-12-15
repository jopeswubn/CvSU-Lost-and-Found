<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}
function is_admin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}
function redirect($path) {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid request token.');
    }
}
function flash($msg, $type = 'success') {
    $_SESSION['flash'] = [$msg, $type];
}
function set_flash($msg, $type = 'success') {
    flash($msg, $type);
}
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        $dismiss = $t === 'success' ? ' data-dismiss-after="5000"' : '';
        echo '<div class="alert alert-' . e($t) . '" role="status"' . $dismiss . '>' . e($m) . '</div>';
        unset($_SESSION['flash']);
    }
}
function format_dt($value) {
    if (!$value) return '-';
    $timestamp = strtotime((string)$value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : '-';
}
function status_badge($status) {
    $status = (string)$status;
    return '<span class="badge status-' . e($status) . '">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}
function render_admin_nav($active = '') {
    $links = [
        'dashboard' => 'Dashboard',
        'items' => 'Items',
        'claims' => 'Claims',
        'users' => 'Users',
        'logs' => 'Logs',
        'lookups' => 'Categories & Locations',
    ];
    echo '<nav class="admin-nav btn-group">';
    foreach ($links as $key => $label) {
        $class = $key === $active ? 'btn' : 'btn btn-outline';
        echo '<a class="' . $class . '" href="' . BASE_URL . '/admin/' . $key . '.php">' . e($label) . '</a>';
    }
    echo '</nav>';
}
function log_action(mysqli $conn, $userId, $action, $details = '') {
    $stmt = $conn->prepare('INSERT INTO audit_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->bind_param('iss', $userId, $action, $details);
    $stmt->execute();
    $stmt->close();
}
function load_lookups(mysqli $conn) {
    $categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetch_all(MYSQLI_ASSOC);
    $locations = $conn->query('SELECT location_id, location_name, zone FROM locations ORDER BY location_name')->fetch_all(MYSQLI_ASSOC);
    return [$categories, $locations];
}
function id_exists(array $rows, string $key, $value) {
    foreach ($rows as $row) {
        if ((string)$row[$key] === (string)$value) return true;
    }
    return false;
}
function select_options(array $rows, string $valueKey, string $labelKey, $selected = '', string $extraKey = '') {
    $html = '';
    foreach ($rows as $row) {
        $label = (string)$row[$labelKey];
        if ($extraKey && !empty($row[$extraKey])) $label .= ' (' . $row[$extraKey] . ')';
        $sel = (string)$row[$valueKey] === (string)$selected ? ' selected' : '';
        $html .= '<option value="' . e($row[$valueKey]) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}
function parse_datetime_input($value) {
    $value = trim((string)$value);
    if ($value === '') return null;
    $date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) return null;
    if ($date > new DateTime()) return null;
    return $date->format('Y-m-d H:i:s');
}

<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

const CATEGORIES = ['Electronics', 'Wallet/Bag', 'ID/Cards', 'Keys', 'Clothing', 'Books/Notes', 'Jewelry', 'Other'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function is_logged_in() { return !empty($_SESSION['user_id']); }
function is_admin() { return ($_SESSION['role'] ?? '') === 'admin'; }
function redirect($path) { header('Location: ' . BASE_URL . '/' . ltrim($path, '/')); exit; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); die('Invalid request token.'); }
}

function flash($msg, $type = 'success') { $_SESSION['flash'] = [$msg, $type]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        echo '<div class="alert alert-' . e($t) . '">' . e($m) . '</div>';
        unset($_SESSION['flash']);
    }
}

function log_action(PDO $pdo, $userId, $action, $details = '') {
    $pdo->prepare('INSERT INTO audit_log (user_id, action, details) VALUES (?,?,?)')->execute([$userId, $action, $details]);
}

// Shared by items/reportFound.php and items/reportLost.php
function save_report(PDO $pdo, string $type) {
    require_once __DIR__ . '/auth_check.php';
    require_once __DIR__ . '/uploadHelper.php';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('items/' . ($type === 'found' ? 'formFound.php' : 'formLost.php'));
    csrf_check();
    $back = 'items/' . ($type === 'found' ? 'formFound.php' : 'formLost.php');
    $title = trim($_POST['title'] ?? ''); $desc = trim($_POST['description'] ?? '');
    $cat = $_POST['category'] ?? ''; $loc = trim($_POST['location'] ?? ''); $date = $_POST['date_event'] ?? '';
    $errors = [];
    if ($title === '' || strlen($title) > 120) $errors[] = 'Title is required (max 120 characters).';
    if (strlen($desc) < 10) $errors[] = 'Description must be at least 10 characters.';
    if (!in_array($cat, CATEGORIES, true)) $errors[] = 'Choose a valid category.';
    if ($loc === '') $errors[] = 'Location is required.';
    if (!$date || strtotime($date) === false || $date > date('Y-m-d')) $errors[] = 'Enter a valid date (not in the future).';
    $photo = null;
    if (!$errors && !empty($_FILES['photo']['name'])) {
        [$ok, $res] = upload_photo($_FILES['photo']);
        if ($ok) $photo = $res; else $errors[] = $res;
    }
    if ($errors) { $_SESSION['old'] = $_POST; flash(implode(' ', $errors), 'error'); redirect($back); }
    $pdo->prepare('INSERT INTO items (user_id,type,title,description,category,location,date_event,photo) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$_SESSION['user_id'], $type, $title, $desc, $cat, $loc, $date, $photo]);
    $id = $pdo->lastInsertId();
    log_action($pdo, $_SESSION['user_id'], "report_$type", "Item #$id: $title");
    unset($_SESSION['old']);
    flash(ucfirst($type) . ' item reported successfully.');
    redirect("items/view.php?id=$id");
}

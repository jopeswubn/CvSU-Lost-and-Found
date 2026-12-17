<?php
// Database connection - edit these for your server
$DB_HOST = 'localhost';
$DB_NAME = 'lostfound_db';
$DB_USER = 'root';
$DB_PASS = '';

$root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docroot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
define('BASE_URL', rtrim($docroot ? str_replace($docroot, '', $root) : '', '/'));
define('UPLOAD_DIR', $root . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');

    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    die('Database connection failed. Check config/db.php and import database/lostfound_db.sql');
}

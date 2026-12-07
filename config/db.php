<?php
// Database connection - edit these for your server
$DB_HOST = 'localhost';
$DB_NAME = 'lostfound';
$DB_USER = 'root';
$DB_PASS = '';

$root    = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docroot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
define('BASE_URL', rtrim($docroot ? str_replace($docroot, '', $root) : '', '/'));
define('UPLOAD_DIR', $root . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('Database connection failed. Check config/db.php and import database/lostfound.sql');
}

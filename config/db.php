<?php
// config/db.php - database connection ($conn) and global constants.
// Change these values if your XAMPP/WAMP setup is different.

// URL path of the project inside htdocs/www (http://localhost/lostfound)
define('BASE_URL', '/lostfound');

// Folder where uploaded photos are saved (and the matching URL)
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

date_default_timezone_set('Asia/Manila');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';            // XAMPP default is an empty password
$db_name = 'lostfound_db';

// Make mysqli throw exceptions so errors are never silently ignored
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    die('Database connection failed. Is MySQL running and is lostfound.sql imported? Check config/db.php.');
}

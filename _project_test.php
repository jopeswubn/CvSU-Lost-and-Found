<?php
require_once __DIR__ . '/config/db.php';

$requiredTables = ['users', 'categories', 'locations', 'items', 'claims', 'notifications', 'audit_logs'];
$missing = [];
foreach ($requiredTables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
    if ($result->num_rows === 0) $missing[] = $table;
}

header('Content-Type: text/plain; charset=utf-8');
echo "Database connection: OK\n";
echo "Missing tables: " . ($missing ? implode(', ', $missing) : 'none') . "\n";
foreach (['users', 'items', 'categories', 'locations'] as $table) {
    $columns = [];
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table`");
        if ($result) while ($row = $result->fetch_assoc()) $columns[] = $row['Field'];
    } catch (Throwable $e) {
        $columns[] = 'TABLE ERROR';
    }
    echo "$table columns: " . implode(', ', $columns) . "\n";
}
echo "PHP: " . PHP_VERSION . "\n";

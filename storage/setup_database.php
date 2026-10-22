<?php
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/app/config/database.php';

echo "Connecting to MySQL server at " . DB_HOST . ":" . DB_PORT . "..." . PHP_EOL;

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . PHP_EOL);
}

// 1. Create Database if not exists
$dbName = DB_NAME;
echo "Creating database if not exists: `$dbName`..." . PHP_EOL;
if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")) {
    die("Failed to create database: " . $conn->error . PHP_EOL);
}

$conn->select_db($dbName);

// Helper to execute multi query file
function runSqlFile($conn, $filePath) {
    echo "Executing " . basename($filePath) . "..." . PHP_EOL;
    $sql = file_get_contents($filePath);
    
    // Split on statements or use multi_query
    if ($conn->multi_query($sql)) {
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        
        if ($conn->errno) {
            echo "Warning/Error in " . basename($filePath) . ": " . $conn->error . PHP_EOL;
        } else {
            echo "Successfully executed " . basename($filePath) . PHP_EOL;
        }
    } else {
        echo "Failed executing " . basename($filePath) . ": " . $conn->error . PHP_EOL;
    }
}

// Run schema, migrations, seeders
$files = [
    ROOT_PATH . '/database/complete_schema.sql',
    ROOT_PATH . '/database/migrations/002_request_logs_and_access.sql',
    ROOT_PATH . '/database/seeders.sql'
];

foreach ($files as $f) {
    if (file_exists($f)) {
        runSqlFile($conn, $f);
    }
}

// Check tables
$result = $conn->query("SHOW TABLES;");
echo PHP_EOL . "--- Current Tables in `$dbName` ---" . PHP_EOL;
while ($row = $result->fetch_row()) {
    echo "  - " . $row[0] . PHP_EOL;
}

$conn->close();
echo PHP_EOL . "Database setup completed successfully!" . PHP_EOL;

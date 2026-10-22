<?php
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/app/config/database.php';

$db = get_db_connection();
$db->query("DROP TABLE IF EXISTS audit_logs;");
$sql = file_get_contents(ROOT_PATH . '/database/audit_logs_table.sql');
if ($db->multi_query($sql)) {
    do {
        if ($res = $db->store_result()) $res->free();
    } while ($db->more_results() && $db->next_result());
    echo "audit_logs table successfully recreated." . PHP_EOL;
} else {
    echo "Error: " . $db->error . PHP_EOL;
}

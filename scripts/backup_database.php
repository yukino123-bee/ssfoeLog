<?php
/**
 * CLI database backup (for cron).
 * Usage: php scripts/backup_database.php [--keep=14]
 *   --keep=N  after backing up, delete all but the newest N "scheduled" backups
 * Example cron (daily 02:00): 0 2 * * * php /path/to/project/scripts/backup_database.php --keep=14
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/app/config/database.php';
require_once ROOT_PATH . '/app/helpers/security.php';
require_once ROOT_PATH . '/app/helpers/encryption.php';
require_once ROOT_PATH . '/app/helpers/backup.php';

$keep = null;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--keep=(\d+)$/', $arg, $m)) {
        $keep = (int) $m[1];
    }
}

$result = backup_create('scheduled');
if (!$result['ok']) {
    fwrite(STDERR, $result['error'] . "\n");
    exit(1);
}

echo "Backup created: {$result['file']} (" . backup_format_bytes($result['size']) . ", {$result['tables']} tables, {$result['rows']} rows)\n";

if ($keep !== null && $keep > 0) {
    $deleted = backup_prune('scheduled', $keep);
    echo "Pruned $deleted old scheduled backup(s), keeping the newest $keep.\n";
}

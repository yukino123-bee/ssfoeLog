<?php
/**
 * CLI data retention enforcement (for cron / scheduled task).
 * Usage: php scripts/run_data_retention.php [--dry-run]
 * Example cron (weekly Sunday 03:00): 0 3 * * 0 php /path/to/project/scripts/run_data_retention.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/helpers/security.php';
require_once APP_PATH . '/helpers/encryption.php';
require_once APP_PATH . '/helpers/retention.php';

$dryRun = in_array('--dry-run', array_slice($argv, 1), true);
$result = retention_run($dryRun, null);

$prefix = $dryRun ? '[DRY RUN] ' : '';
echo $prefix . "Data retention check completed.\n";
foreach ($result['counts'] as $metric => $value) {
    echo "  - {$metric}: {$value}\n";
}

if (!empty($result['errors'])) {
    fwrite(STDERR, "Errors:\n");
    foreach ($result['errors'] as $err) {
        fwrite(STDERR, "  ! {$err}\n");
    }
    exit(1);
}

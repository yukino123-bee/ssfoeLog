<?php
/**
 * Adds the admin new-device check structures to an existing database.
 * Safe to run more than once.   Usage: php scripts/apply_security_migration.php
 */
if (PHP_SAPI !== 'cli') {
    exit("Run this script from the command line.\n");
}

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/app/config/database.php';

$db = get_db_connection();

$columns = [
    'last_login_at' => "DATETIME NULL",
    'last_login_ip' => "VARCHAR(45) NULL",
];

foreach ($columns as $name => $definition) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = ?");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->bind_result($exists);
    $stmt->fetch();
    $stmt->close();
    if ($exists) {
        echo "users.$name already exists\n";
        continue;
    }
    $db->query("ALTER TABLE users ADD COLUMN `$name` $definition");
    echo "users.$name added\n";
}

// Earlier draft of this feature used an authenticator app; those columns are no longer used.
foreach (['mfa_enabled', 'mfa_secret', 'mfa_last_step', 'mfa_recovery_codes'] as $legacy) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = ?");
    $stmt->bind_param('s', $legacy);
    $stmt->execute();
    $stmt->bind_result($has);
    $stmt->fetch();
    $stmt->close();
    if ($has) {
        $db->query("ALTER TABLE users DROP COLUMN `$legacy`");
        echo "users.$legacy removed (no longer used)\n";
    }
}

$db->query("CREATE TABLE IF NOT EXISTS admin_trusted_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    label VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used_at DATETIME NULL,
    expires_at DATETIME NOT NULL,
    UNIQUE KEY uq_token (token_hash),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "admin_trusted_devices ready\n";

$db->query("CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    resource_type VARCHAR(50) NOT NULL,
    resource_id INT DEFAULT NULL,
    details JSON,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "audit_logs ready\nDone.\n";

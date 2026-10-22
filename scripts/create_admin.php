<?php
/**
 * CLI script to create an administrator account
 * Usage: php scripts/create_admin.php "Full Name" "email@example.com" "password"
 */

require_once __DIR__ . '/../app/config/database.php';

$db = get_db_connection();

$fullname = $argv[1] ?? null;
$email = $argv[2] ?? null;
$password = $argv[3] ?? null;

if (!$fullname || !$email || !$password) {
    echo "Usage: php scripts/create_admin.php \"Full Name\" \"email@example.com\" \"password\"\n";
    exit(1);
}

require_once __DIR__ . '/../app/helpers/password_validator.php';
$check = validate_password($password);
if (!$check['valid']) {
    echo "Error: " . implode('; ', $check['errors']) . "\n";
    exit(1);
}

$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc()) {
    echo "Error: User with email '{$email}' already exists.\n";
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'admin';
$stmt = $db->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $fullname, $email, $hash, $role);

if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    $stmtInfo = $db->prepare("INSERT INTO admin_info (user_id, department, position) VALUES (?, 'Administration', 'System Administrator')");
    $stmtInfo->bind_param("i", $userId);
    $stmtInfo->execute();
    echo "Admin account '{$email}' created successfully (ID: {$userId}).\n";
} else {
    echo "Error: Failed to create admin: " . $stmt->error . "\n";
    exit(1);
}

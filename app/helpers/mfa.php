<?php
/**
 * New-device verification for administrators.
 * A browser that is not remembered must enter a 6-digit code emailed to the admin.
 * A remembered browser (cookie + database record, 30 days) signs in with the password only.
 */

const MFA_DEVICE_COOKIE = 'cas_device';
const MFA_DEVICE_DAYS = 30;
const DEVICE_CODE_TTL = 600;

/** False when the device check has been switched off in .env (ADMIN_DEVICE_CHECK=false). */
function device_check_enabled(): bool {
    return filter_var(app_env('ADMIN_DEVICE_CHECK', 'true'), FILTER_VALIDATE_BOOLEAN);
}

function mfa_device_cookie_options(int $expires): array {
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function mfa_device_label(): string {
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown browser');
    return mb_substr(preg_replace('/[^\x20-\x7E]/', '', $ua), 0, 200);
}

/** Remember this browser for MFA_DEVICE_DAYS days. */
function mfa_trust_this_device(int $userId): void {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $label = mfa_device_label();
    $ip = get_client_ip();
    $db = get_db_connection();
    $stmt = $db->prepare("INSERT INTO admin_trusted_devices (user_id, token_hash, label, ip_address, expires_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL " . (int) MFA_DEVICE_DAYS . " DAY))");
    $stmt->bind_param('isss', $userId, $hash, $label, $ip);
    $stmt->execute();
    setcookie(MFA_DEVICE_COOKIE, $userId . '.' . $token, mfa_device_cookie_options(time() + MFA_DEVICE_DAYS * 86400));
}

/** True when this browser holds a valid, unexpired trusted-device cookie for the user. */
function mfa_is_trusted_device(int $userId): bool {
    $cookie = $_COOKIE[MFA_DEVICE_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/^(\d+)\.([a-f0-9]{64})$/', $cookie, $m) || (int) $m[1] !== $userId) {
        return false;
    }
    $hash = hash('sha256', $m[2]);
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT id FROM admin_trusted_devices WHERE user_id = ? AND token_hash = ? AND expires_at > NOW() LIMIT 1");
    $stmt->bind_param('is', $userId, $hash);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return false;
    }
    $touch = $db->prepare("UPDATE admin_trusted_devices SET last_used_at = NOW() WHERE id = ?");
    $touch->bind_param('i', $row['id']);
    $touch->execute();
    return true;
}

function mfa_forget_devices(int $userId): void {
    $db = get_db_connection();
    $stmt = $db->prepare("DELETE FROM admin_trusted_devices WHERE user_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    setcookie(MFA_DEVICE_COOKIE, '', mfa_device_cookie_options(time() - 3600));
}

function mfa_list_devices(int $userId): array {
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT label, ip_address, created_at, last_used_at, expires_at FROM admin_trusted_devices WHERE user_id = ? AND expires_at > NOW() ORDER BY created_at DESC");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Create a code, keep only its keyed hash in the session, and email it to the admin.
 * Returns true when the email was handed to the mail server.
 */
function device_code_send(array $user): bool {
    $userId = (int) $user['id'];
    if (!rate_limit_key_allow('admin-device-send', (string) $userId, 5, 3600)) {
        return false;
    }

    $code = (string) random_int(100000, 999999);
    $_SESSION['mfa_pending'] = [
        'user_id' => $userId,
        'started' => time(),
        'hash' => otp_hash($code, 'admin-device:' . $userId),
        'expires_at' => time() + DEVICE_CODE_TTL,
        'attempts' => 0,
        'sent_at' => time(),
    ];

    require_once APP_PATH . '/helpers/email.php';
    $when = date('F j, Y \a\t g:i A');
    $ip = htmlspecialchars(get_client_ip(), ENT_QUOTES, 'UTF-8');
    $device = htmlspecialchars(mfa_device_label(), ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars((string) $user['fullname'], ENT_QUOTES, 'UTF-8');
    $body = "<p>Hello {$name},</p>"
        . "<p>Someone entered your password on a browser we do not recognise. To finish signing in, type this code:</p>"
        . "<p style=\"font-size:32px;font-weight:bold;letter-spacing:6px;font-family:monospace;\">{$code}</p>"
        . "<p>It works for 10 minutes.</p>"
        . "<ul><li>Time: {$when}</li><li>Network address: {$ip}</li><li>Browser: {$device}</li></ul>"
        . "<p><strong>If this was not you</strong>, do not share the code, and change your password right away.</p>";

    return (bool) send_email($user['email'], 'Your sign-in code - Communifund Assistance', $body);
}

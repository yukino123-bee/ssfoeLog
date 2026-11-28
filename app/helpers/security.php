<?php
/**
 * Security Helpers - app secret key, OTP hashing,
 * audit logging, keyed rate limits and HTTPS detection.
 */

/**
 * Secret key used for HMACs and encryption. Taken from APP_KEY in .env, or
 * generated once into storage/app.key (mode 0600) when APP_KEY is empty.
 */
function app_secret_key(): string {
    static $key = null;
    if ($key !== null) {
        return $key;
    }

    $fromEnv = (string) app_env('APP_KEY', '');
    if (strlen($fromEnv) >= 32) {
        return $key = hash('sha256', $fromEnv, true);
    }

    $file = ROOT_PATH . '/storage/app.key';
    if (is_file($file)) {
        $stored = trim((string) file_get_contents($file));
        if (strlen($stored) >= 32) {
            return $key = hash('sha256', $stored, true);
        }
    }

    $generated = bin2hex(random_bytes(32));
    if (file_put_contents($file, $generated, LOCK_EX) === false) {
        throw new RuntimeException('Unable to create the application key file.');
    }
    @chmod($file, 0600);
    return $key = hash('sha256', $generated, true);
}

/** Keyed hash of an OTP. Bound to the target so a code cannot be moved to another number. */
function otp_hash(string $otp, string $target): string {
    return hash_hmac('sha256', $otp . '|' . strtolower($target), app_secret_key());
}

/**
 * Best-effort audit entry. Never throws and never stores passwords, OTPs or codes.
 */
function audit_event(?int $userId, string $action, array $details = [], string $resourceType = 'security', int $resourceId = 0): void {
    try {
        require_once APP_PATH . '/models/AuditLog.php';
        (new AuditLog())->log($userId ?: null, $action, $resourceType, $resourceId, json_encode($details));
    } catch (\Throwable $e) {
        error_log('audit_event failed: ' . $e->getMessage());
    }
}

/**
 * Keyed sliding-window limiter stored in storage/rate_limits (works without a session).
 * Returns true when the action is allowed. With $consume=false it only checks.
 */
function rate_limit_key_allow(string $bucket, string $id, int $max, int $windowSeconds, bool $consume = true): bool {
    $dir = ROOT_PATH . '/storage/rate_limits/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $file = $dir . 'k_' . hash('sha256', $bucket . '|' . strtolower($id)) . '.json';
    $handle = fopen($file, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        error_log('rate_limit_key_allow: storage unavailable');
        return false; // fail closed
    }
    $data = json_decode((string) stream_get_contents($handle), true);
    $now = time();
    $hits = array_values(array_filter(is_array($data) ? $data : [], fn($t) => is_int($t) && $t > $now - $windowSeconds));
    $allowed = count($hits) < $max;
    if ($allowed && $consume) {
        $hits[] = $now;
    }
    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($hits));
    flock($handle, LOCK_UN);
    fclose($handle);
    return $allowed;
}

/** Forget the hits recorded for a key (e.g. after a successful login). */
function rate_limit_key_clear(string $bucket, string $id): void {
    $file = ROOT_PATH . '/storage/rate_limits/k_' . hash('sha256', $bucket . '|' . strtolower($id)) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

/** Admin session limits in seconds (override with ADMIN_IDLE_MINUTES / ADMIN_SESSION_HOURS). */
function admin_idle_limit(): int {
    return max(5, (int) app_env('ADMIN_IDLE_MINUTES', '30')) * 60;
}

function admin_absolute_limit(): int {
    return max(1, (int) app_env('ADMIN_SESSION_HOURS', '8')) * 3600;
}

/** True when an admin session exists but has outlived its idle or absolute limit. */
function admin_session_expired(): bool {
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    $now = time();
    $last = (int) ($_SESSION['last_activity'] ?? 0);
    $start = (int) ($_SESSION['login_at'] ?? 0);
    return $last === 0 || $start === 0
        || ($now - $last) > admin_idle_limit()
        || ($now - $start) > admin_absolute_limit();
}

/**
 * True only for a live administrator session: signed in, not idle or past the
 * 8-hour limit, and the account still exists as an admin. Used by routes that
 * are shared with applicants and so do not run auth_middleware.
 */
function admin_session_is_active(): bool {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== ROLE_ADMIN || admin_session_expired()) {
        return false;
    }
    require_once APP_PATH . '/models/User.php';
    $account = (new User())->findById((int) $_SESSION['user_id']);
    if (!$account || ($account['role'] ?? null) !== ROLE_ADMIN) {
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

/** End the admin part of the session but keep nothing sensitive. */
function admin_session_destroy(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Plain-language catalogue of audit actions for the Account Security activity log.
 * Each entry: [category, label, tone]. Categories: signin, changes, data, warnings.
 */
function audit_action_catalog(): array {
    return [
        'LOGIN_SUCCESS' => ['signin', 'Signed in', 'ok'],
        'LOGOUT' => ['signin', 'Signed out', 'ok'],
        'NEW_DEVICE_LOGIN' => ['signin', 'Signed in from a new browser (code confirmed)', 'info'],
        'DEVICE_CODE_SENT' => ['signin', 'Sign-in code emailed', 'info'],
        'DEVICE_TRUSTED' => ['signin', 'Browser remembered for 30 days', 'info'],
        'DEVICES_FORGOTTEN' => ['signin', 'All remembered browsers removed', 'info'],
        'SESSION_EXPIRED' => ['signin', 'Signed out automatically (inactive)', 'info'],
        'PASSWORD_CHANGED' => ['changes', 'Password changed', 'change'],
        'PROFILE_UPDATED' => ['changes', 'Profile updated', 'change'],
        'REQUEST_STATUS_CHANGED' => ['changes', 'Application status changed', 'change'],
        'PROGRAM_CREATED' => ['changes', 'Program added', 'change'],
        'PROGRAM_UPDATED' => ['changes', 'Program edited', 'change'],
        'PROGRAM_DELETED' => ['changes', 'Program deleted', 'change'],
        'ANNOUNCEMENT_CREATED' => ['changes', 'Announcement posted', 'change'],
        'ANNOUNCEMENT_UPDATED' => ['changes', 'Announcement edited', 'change'],
        'ANNOUNCEMENT_DELETED' => ['changes', 'Announcement deleted', 'change'],
        'WEBSITE_PAUSED' => ['changes', 'Public website paused', 'change'],
        'WEBSITE_REOPENED' => ['changes', 'Public website reopened', 'change'],
        'DATA_EXPORTED' => ['data', 'Data exported', 'data'],
        'DOCUMENT_DOWNLOADED' => ['data', 'Applicant document downloaded', 'data'],
        'REQUEST_VIEWED' => ['data', 'Application opened', 'data'],
        'REQUEST_SUBMITTED' => ['data', 'New application received', 'data'],
        'BACKUP_CREATED' => ['data', 'Backup created', 'data'],
        'BACKUP_DOWNLOADED' => ['data', 'Backup downloaded (data exported)', 'data'],
        'BACKUP_UPLOADED' => ['data', 'Backup file added (data imported)', 'data'],
        'BACKUP_RESTORED' => ['data', 'Backup restored (data imported)', 'data'],
        'BACKUP_RESTORE_FAILED' => ['warnings', 'Backup restore failed', 'bad'],
        'BACKUP_DELETED' => ['data', 'Backup deleted', 'data'],
        'RETENTION_CLEANUP_RUN' => ['data', 'Data retention cleanup ran', 'data'],
        'LOGIN_FAILED' => ['warnings', 'Wrong password entered', 'bad'],
        'LOGIN_LOCKED' => ['warnings', 'Account paused after too many wrong passwords', 'bad'],
        'MFA_FAILED' => ['warnings', 'Wrong sign-in code entered', 'bad'],
        'MFA_LOCKED' => ['warnings', 'Sign-in paused after too many wrong codes', 'bad'],
        'DEVICE_CODE_NOT_SENT' => ['warnings', 'Sign-in code could not be emailed', 'bad'],
        'SECURITY_CHANGE_REFUSED' => ['warnings', 'Security change refused (wrong password)', 'bad'],
        'SESSION_REVOKED' => ['warnings', 'Signed out: account no longer allowed', 'bad'],
        'OTP_TARGET_THROTTLED' => ['warnings', 'Applicant code requests blocked (too many)', 'bad'],
        'SUBMIT_IDENTITY_MISMATCH' => ['warnings', 'Application refused (different phone/email than verified)', 'bad'],
    ];
}

/** Action names belonging to one category tab (empty array = all). */
function audit_actions_in_category(string $category): array {
    $out = [];
    foreach (audit_action_catalog() as $action => $info) {
        if ($info[0] === $category) {
            $out[] = $action;
        }
    }
    return $out;
}

/** One plain sentence about the details of an entry (all text; escape on output). */
function audit_details_text(string $action, ?string $json, $resourceId): string {
    $d = json_decode((string) $json, true);
    $d = is_array($d) ? $d : [];
    $id = (int) $resourceId;
    switch ($action) {
        case 'DATA_EXPORTED':
            return trim(($d['what'] ?? 'Data') . ' - ' . ($d['rows'] ?? '?') . ' rows, ' . strtoupper((string) ($d['format'] ?? '')));
        case 'REQUEST_STATUS_CHANGED':
            return 'Application #' . $id . ': ' . ucfirst((string) ($d['from'] ?? '?')) . ' to ' . ucfirst((string) ($d['to'] ?? '?'));
        case 'DOCUMENT_DOWNLOADED':
            return 'Application #' . $id . ' (' . ($d['field'] ?? 'file') . ')';
        case 'REQUEST_VIEWED':
        case 'REQUEST_SUBMITTED':
            return 'Application #' . $id . (isset($d['reference']) && $d['reference'] !== '' ? ' (ref ' . $d['reference'] . ')' : '') . (isset($d['type']) ? ', ' . ucfirst((string) $d['type']) : '');
        case 'PASSWORD_CHANGED':
        case 'PROFILE_UPDATED':
            return 'Changed: ' . implode(', ', (array) ($d['changed'] ?? []));
        case 'PROGRAM_CREATED':
        case 'PROGRAM_UPDATED':
            return (string) ($d['name'] ?? '');
        case 'ANNOUNCEMENT_CREATED':
        case 'ANNOUNCEMENT_UPDATED':
            return (string) ($d['title'] ?? '');
        case 'LOGIN_FAILED':
        case 'LOGIN_LOCKED':
            return isset($d['email']) ? 'Email tried: ' . $d['email'] : '';
        case 'LOGIN_SUCCESS':
            return ['password-only' => 'Password only', 'trusted-device' => 'Remembered browser', 'device-code' => 'Emailed code'][$d['how'] ?? ''] ?? '';
        case 'RETENTION_CLEANUP_RUN':
            return 'Logs: ' . (int) ($d['audit_logs_deleted'] ?? 0)
                . ', OTPs: ' . (int) ($d['otp_records_deleted'] ?? 0)
                . ', Devices: ' . (int) ($d['expired_devices_deleted'] ?? 0)
                . ', Backups: ' . (int) ($d['backups_pruned'] ?? 0)
                . ', Requests purged: ' . (int) ($d['resolved_requests_purged'] ?? 0)
                . ', Files: ' . (int) ($d['document_files_deleted'] ?? 0);
    }
    if (isset($d['file'])) {
        return 'File: ' . $d['file'];
    }
    return '';
}


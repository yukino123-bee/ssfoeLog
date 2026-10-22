<?php
/**
 * Auth Middleware - Ensures user is logged in
 * Enforces idle/absolute session limits and re-checks the account on every request.
 */

function auth_middleware() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if user is logged in
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        redirect(base_url('login'));
    }

    if (admin_session_expired()) {
        audit_event((int) $_SESSION['user_id'], 'SESSION_EXPIRED');
        admin_session_destroy();
        session_start();
        $_SESSION['success_message'] = 'For your security you were signed out after a period of inactivity. Please sign in again.';
        redirect(base_url('login'));
    }

    // The account must still exist and still be an administrator.
    require_once APP_PATH . '/models/User.php';
    $account = (new User())->findById((int) $_SESSION['user_id']);
    if (!$account || ($account['role'] ?? null) !== ROLE_ADMIN) {
        audit_event((int) $_SESSION['user_id'], 'SESSION_REVOKED');
        admin_session_destroy();
        session_start();
        redirect(base_url('login'));
    }

    $_SESSION['last_activity'] = time();
}

<?php
/**
 * Admin Only Middleware - Ensures user has admin role
 */

require_once __DIR__ . '/auth.php';

function admin_only_middleware() {
    auth_middleware();

    if (($_SESSION['role'] ?? null) !== ROLE_ADMIN) {
        redirect(base_url('login'));
    }
}

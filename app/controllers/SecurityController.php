<?php
/**
 * SecurityController - Administrator account security (remembered browsers)
 */

class SecurityController {

    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        require_once APP_PATH . '/models/User.php';
        require_once APP_PATH . '/helpers/mfa.php';
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $user = (new User())->findById($userId);
        if (!$user || ($user['role'] ?? null) !== ROLE_ADMIN) {
            redirect(base_url('login'));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->forgetDevices($user);
            redirect(base_url('admin/security'));
        }

        // Activity log: whole-system activity, newest first, with simple filters.
        require_once APP_PATH . '/models/AuditLog.php';
        $tabs = ['all' => 'Everything', 'signin' => 'Sign-ins', 'changes' => 'Changes', 'data' => 'Data in & out', 'warnings' => 'Warnings'];
        $tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'all';
        $from = is_string($_GET['from'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : '';
        $to = is_string($_GET['to'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']) ? $_GET['to'] : '';
        $perPage = 25;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $catalog = audit_action_catalog();
        $actions = $tab === 'all' ? array_keys($catalog) : audit_actions_in_category($tab);
        $log = (new AuditLog())->search($actions, $from, $to, $perPage, ($page - 1) * $perPage);
        $logRows = $log['rows'];
        $logTotal = $log['total'];
        $totalPages = max(1, (int) ceil($logTotal / $perPage));

        $devices = mfa_list_devices($userId);
        $checkOn = device_check_enabled();
        $lastLoginAt = $user['last_login_at'] ?? null;
        $lastLoginIp = $user['last_login_ip'] ?? null;

        $title = "Account Security - " . APP_NAME;
        require_once APP_PATH . '/views/admin/security.php';
    }

    /** Remove every remembered browser (needs the current password). */
    private function forgetDevices(array $user): void {
        $userId = (int) $user['id'];
        if (!rate_limit_key_allow('security-fail', (string) $userId, 5, 900, false)) {
            $_SESSION['error_message'] = 'Too many wrong attempts. Please wait 15 minutes and try again.';
            return;
        }
        $password = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        if (!password_verify($password, (string) $user['password'])) {
            rate_limit_key_allow('security-fail', (string) $userId, 5, 900, true);
            audit_event($userId, 'SECURITY_CHANGE_REFUSED', ['action' => 'forget_devices']);
            $_SESSION['error_message'] = 'Your password was not correct, so nothing was changed.';
            return;
        }
        mfa_forget_devices($userId);
        audit_event($userId, 'DEVICES_FORGOTTEN');
        $_SESSION['success_message'] = 'All remembered browsers were removed. A code will be emailed the next time anyone signs in from a browser.';
    }
}

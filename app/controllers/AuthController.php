<?php
/**
 * AuthController - Handles Login (with two-step verification) and Logout
 */

require_once APP_PATH . '/helpers/mfa.php';

class AuthController {

    // After this many wrong passwords for one email, that email is paused for the window below.
    private const LOGIN_MAX_FAILURES = 5;
    private const LOGIN_WINDOW = 900;
    private const MFA_MAX_FAILURES = 5;
    private const MFA_WINDOW = 900;

    public function login() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Already signed in with a live session: go straight to the dashboard.
        if (!empty($_SESSION['user_id']) && !admin_session_expired()) {
            redirect(base_url('admin/dashboard'));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $emailInput = $_POST['email'] ?? '';
            $email = is_string($emailInput) ? trim($emailInput) : '';
            $password = $_POST['password'] ?? '';

            if (!is_string($emailInput) || !is_string($password) || strlen($email) > 254 || strlen($password) > 1024) {
                $error_message = 'Invalid credentials. Please try again.';
            } elseif (!rate_limit_key_allow('login-fail', $email, self::LOGIN_MAX_FAILURES, self::LOGIN_WINDOW, false)) {
                audit_event(null, 'LOGIN_LOCKED', ['email' => $email]);
                $error_message = 'Too many failed attempts for this account. Please wait 15 minutes and try again.';
            } else {
                require_once APP_PATH . '/models/User.php';
                $userModel = new User();
                $user = $userModel->findByEmail($email);

                // Always run a password check so response time does not reveal which emails exist.
                $hash = $user['password'] ?? '$2y$12$Vy/wBdHuLi9GhdoG1SX3a.ABtVIr4bNNF5lYHPjFD/t/ynbIHbD/6';
                $passwordOk = password_verify($password, $hash) && $user;

                if (!$passwordOk || ($user['role'] ?? null) !== ROLE_ADMIN) {
                    rate_limit_key_allow('login-fail', $email, self::LOGIN_MAX_FAILURES, self::LOGIN_WINDOW, true);
                    audit_event($user ? (int) $user['id'] : null, 'LOGIN_FAILED', ['email' => $email]);
                    $error_message = 'Invalid credentials. Please try again.';
                } else {
                    rate_limit_key_clear('login-fail', $email);
                    $userId = (int) $user['id'];

                    // A browser we do not know must prove it is the admin with an emailed code.
                    if (device_check_enabled() && !mfa_is_trusted_device($userId)) {
                        session_regenerate_id(true);
                        if (!device_code_send($user)) {
                            unset($_SESSION['mfa_pending']);
                            audit_event($userId, 'DEVICE_CODE_NOT_SENT');
                            $error_message = 'We could not send your sign-in code right now. Please try again in a few minutes or ask your IT support person.';
                        } else {
                            audit_event($userId, 'DEVICE_CODE_SENT');
                            redirect(base_url('login/mfa'));
                        }
                    } else {
                        $this->completeLogin($user, device_check_enabled() ? 'trusted-device' : 'password-only');
                    }
                }
            }
        }

        $title = "Login - " . APP_NAME;
        require_once APP_PATH . '/views/auth/login.php';
    }

    /** Second step on a new browser: the 6-digit code emailed to the admin. */
    public function mfa() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $pending = $_SESSION['mfa_pending'] ?? null;
        if (!is_array($pending) || time() > (int) ($pending['expires_at'] ?? 0)) {
            unset($_SESSION['mfa_pending']);
            $_SESSION['error_message'] = 'Your sign-in code expired. Please sign in again to get a new one.';
            redirect(base_url('login'));
        }

        require_once APP_PATH . '/models/User.php';
        $userModel = new User();
        $userId = (int) $pending['user_id'];
        $user = $userModel->findById($userId);
        if (!$user || ($user['role'] ?? null) !== ROLE_ADMIN) {
            unset($_SESSION['mfa_pending']);
            redirect(base_url('login'));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $bucket = 'mfa-fail';

            if (($_POST['action'] ?? '') === 'resend') {
                if ((time() - (int) ($pending['sent_at'] ?? 0)) < 60) {
                    $error_message = 'Please wait a minute before asking for another code.';
                } elseif (device_code_send($user)) {
                    $info_message = 'A new code was sent to your email.';
                    $pending = $_SESSION['mfa_pending'];
                } else {
                    $error_message = 'We could not send a new code right now. Please try again later.';
                }
            } elseif (!rate_limit_key_allow($bucket, (string) $userId, self::MFA_MAX_FAILURES, self::MFA_WINDOW, false)) {
                audit_event($userId, 'MFA_LOCKED');
                unset($_SESSION['mfa_pending']);
                $_SESSION['error_message'] = 'Too many wrong codes. Please wait 15 minutes and try again.';
                redirect(base_url('login'));
            } else {
                $code = is_string($_POST['code'] ?? null) ? preg_replace('/\D/', '', $_POST['code']) : '';
                $_SESSION['mfa_pending']['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;

                if ($_SESSION['mfa_pending']['attempts'] > 5) {
                    unset($_SESSION['mfa_pending']);
                    $_SESSION['error_message'] = 'Too many wrong codes. Please sign in again to get a new code.';
                    redirect(base_url('login'));
                }

                if (strlen($code) === 6 && hash_equals($pending['hash'], otp_hash($code, 'admin-device:' . $userId))) {
                    rate_limit_key_clear($bucket, (string) $userId);
                    unset($_SESSION['mfa_pending']);
                    if (!empty($_POST['remember_device'])) {
                        mfa_trust_this_device($userId);
                        audit_event($userId, 'DEVICE_TRUSTED');
                    }
                    audit_event($userId, 'NEW_DEVICE_LOGIN');
                    $this->completeLogin($user, 'device-code');
                }

                rate_limit_key_allow($bucket, (string) $userId, self::MFA_MAX_FAILURES, self::MFA_WINDOW, true);
                audit_event($userId, 'MFA_FAILED');
                $error_message = 'That code is not correct. Please check your email and try again.';
            }
        }

        $maskedEmail = preg_replace('/(?<=.).(?=[^@]*@)/', '*', (string) $user['email']);
        $title = "Confirm New Device - " . APP_NAME;
        require_once APP_PATH . '/views/auth/mfa.php';
    }

    /** Create the signed-in session and go to the dashboard. */
    private function completeLogin(array $user, string $how): void {
        $keepMessage = $_SESSION['success_message'] ?? null;
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_fullname'] = $user['fullname'];
        $_SESSION['user_image'] = $user['profile_image'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_at'] = time();
        $_SESSION['last_activity'] = time();
        if ($keepMessage) {
            $_SESSION['success_message'] = $keepMessage;
        }

        (new User())->recordLogin((int) $user['id'], get_client_ip());
        audit_event((int) $user['id'], 'LOGIN_SUCCESS', ['how' => $how]);
        redirect(base_url('admin/dashboard'));
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect(base_url('admin/dashboard'));
        }

        if (!empty($_SESSION['user_id'])) {
            audit_event((int) $_SESSION['user_id'], 'LOGOUT');
        }
        session_unset();
        session_destroy();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        redirect(base_url('login'));
    }
}

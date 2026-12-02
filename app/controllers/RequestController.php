<?php
/**
 * RequestController - Handles client requests and programs
 */

class RequestController {

    public function landing() {
        require_once APP_PATH . '/models/Announcement.php';
        $announcementModel = new Announcement();
        $announcements = $announcementModel->getAll(5); // Fetch top 5 recent announcements

        require_once APP_PATH . '/models/Request.php';
        require_once APP_PATH . '/models/Program.php';
        $landingStats = (new Request())->getPublicStats();
        $landingStats['active_programs'] = (new Program())->countActive();
        
        $title = "Communifund Assistance System - Get Started";
        require_once APP_PATH . '/views/client/landing.php';
    }

    public function contact() {
        $title = "Contact Us - " . APP_NAME;
        require_once APP_PATH . '/views/client/contact.php';
    }

    public function track() {
        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        
        $identifier = '';
        $requests = [];
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = $_POST['identifier'] ?? '';
            $identifier = is_string($input) ? strtoupper(trim($input)) : '';
            if (is_reference_number($identifier)) {
                $requests = $requestModel->getPublicStatusByReferenceNumber($identifier);
            }
        } elseif (isset($_SESSION['track_reference_once']) && is_string($_SESSION['track_reference_once'])) {
            $identifier = strtoupper(trim($_SESSION['track_reference_once']));
            unset($_SESSION['track_reference_once']);
            if (is_reference_number($identifier)) {
                $requests = $requestModel->getPublicStatusByReferenceNumber($identifier);
            }
        }
        
        $title = "Track Your Request";
        require_once APP_PATH . '/views/client/track_status.php';
    }

    public function viewDetails() {
        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        
        $email = '';
        $contact_or_email = '';
        $reference = '';
        $requests = [];
        $searched = false;

        if (isset($_GET['ref']) && is_string($_GET['ref']) && is_reference_number(strtoupper($_GET['ref']))) {
            $reference = strtoupper($_GET['ref']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $contact_or_email = is_string($_POST['contact_or_email'] ?? null)
                ? trim($_POST['contact_or_email'])
                : (is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '');
            $email = $contact_or_email;
            $reference = is_string($_POST['reference'] ?? null) ? strtoupper(trim($_POST['reference'])) : '';

            $digitsOnly = preg_replace('/\D+/', '', $contact_or_email);
            $isEmail = filter_var($contact_or_email, FILTER_VALIDATE_EMAIL) !== false;
            $isPhone = preg_match('/^(09\d{9}|639\d{9})$/', $digitsOnly) === 1;

            if (($isEmail || $isPhone) && is_reference_number($reference)) {
                $requests = $requestModel->getByContactOrEmailAndReferenceWithDetails($contact_or_email, $reference);
                $searched = true;
                if (!empty($requests)) {
                    session_regenerate_id(true);
                }
                foreach ($requests as $matchedRequest) {
                    $this->authorizeRequestForSession((int) $matchedRequest['id']);
                }
            } else {
                $searched = true;
            }
        }
        
        $title = "View Request Details";
        require_once APP_PATH . '/views/client/view_details.php';
    }

    protected function requireApplyAccess($program = 'educational') {
        if (!client_has_program_apply_access()) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $_SESSION['otp_redirect_program'] = $program;
            $_SESSION['error_message'] = "Please complete OTP verification to unlock assistance programs.";
            redirect(base_url('client/verify?program=' . urlencode($program)));
        }
    }

    public function verify() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $program = is_string($_GET['program'] ?? null) ? trim($_GET['program']) : ($_SESSION['otp_redirect_program'] ?? 'educational');
        $allowed = ['educational', 'medical', 'burial', 'employment', 'transportation'];
        if (in_array($program, $allowed, true)) {
            $_SESSION['otp_redirect_program'] = $program;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $otpInput = trim((string) ($_POST['otp_code'] ?? ''));
            $otpInput = preg_replace('/[^0-9]/', '', $otpInput);
            $pendingOtp = $_SESSION['pending_otp'] ?? null;

            if (!$pendingOtp || empty($pendingOtp['hash'])) {
                $_SESSION['error_message'] = "No pending verification found. Please request a new verification code.";
                redirect(base_url('client/verify'));
            }

            if (time() > $pendingOtp['expires_at']) {
                unset($_SESSION['pending_otp']);
                $_SESSION['error_message'] = "Verification code has expired. Please request a new code.";
                redirect(base_url('client/verify'));
            }

            // Rate-limit guesses: max 5 attempts per OTP
            $_SESSION['pending_otp']['attempts'] = ($pendingOtp['attempts'] ?? 0) + 1;
            if ($_SESSION['pending_otp']['attempts'] > 5) {
                unset($_SESSION['pending_otp']);
                $_SESSION['error_message'] = "Too many failed attempts. For your security, this verification code has been canceled. Please request a new code.";
                redirect(base_url('client/verify'));
            }

            $submittedHash = otp_hash($otpInput, (string) $pendingOtp['target']);
            if (hash_equals($pendingOtp['hash'], $submittedHash)) {
                // Success: unlock all programs
                session_regenerate_id(true);
                $_SESSION['client_otp_verified'] = true;
                $_SESSION['client_otp_verified_at'] = time();
                $_SESSION['client_verified_target'] = $pendingOtp['target'];
                $_SESSION['client_verified_channel'] = $pendingOtp['channel'];

                if ($pendingOtp['channel'] === 'sms') {
                    $_SESSION['client_autofill_phone'] = $pendingOtp['target'];
                } else {
                    $_SESSION['client_autofill_email'] = $pendingOtp['target'];
                }

                // Update database record
                try {
                    $db = get_db_connection();
                    $stmt = $db->prepare("UPDATE otp_verifications SET is_verified = 1 WHERE target = ? AND otp_hash = ? ORDER BY id DESC LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param("ss", $pendingOtp['target'], $pendingOtp['hash']);
                        $stmt->execute();
                    }
                } catch (\Throwable $e) {
                    error_log("Failed to update otp_verifications: " . $e->getMessage());
                }

                unset($_SESSION['pending_otp']);
                $_SESSION['success_message'] = "Verification successful! All assistance programs are now unlocked.";

                $dest = $_SESSION['otp_redirect_program'] ?? 'educational';
                redirect(base_url('client/' . $dest));
            } else {
                $remaining = 5 - $_SESSION['pending_otp']['attempts'];
                $_SESSION['error_message'] = "Invalid verification code. Please check and try again. ({$remaining} attempt(s) remaining)";
                redirect(base_url('client/verify'));
            }
        }

        $title = "Unlock Programs - OTP Verification";
        require_once APP_PATH . '/views/client/verify_otp.php';
    }

    public function sendOtp() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('client/verify'));
        }

        $channel = trim((string) ($_POST['channel'] ?? 'sms'));
        $program = trim((string) ($_POST['program'] ?? ''));
        if (in_array($program, ['educational', 'medical', 'burial', 'employment', 'transportation'], true)) {
            $_SESSION['otp_redirect_program'] = $program;
        }

        // 60-second cooldown check between requests
        $lastSent = $_SESSION['otp_last_sent_at'] ?? 0;
        $now = time();
        if (($now - $lastSent) < 60) {
            $waitSeconds = 60 - ($now - $lastSent);
            $_SESSION['error_message'] = "Please wait {$waitSeconds} seconds before requesting another verification code.";
            redirect(base_url('client/verify'));
        }

        require_once APP_PATH . '/helpers/sms.php';
        require_once APP_PATH . '/helpers/email.php';

        $target = '';
        $network = '';

        if ($channel === 'sms') {
            $rawNumber = trim((string) ($_POST['mobile_number'] ?? ''));
            $formatted = format_ph_number($rawNumber);

            if (!is_valid_ph_number($formatted)) {
                $_SESSION['error_message'] = "Please enter a valid 11-digit Philippine mobile number starting with 09 (e.g., 09171234567).";
                redirect(base_url('client/verify'));
            }

            // Enforce carrier restriction: Globe, TM, DITO only!
            $carrier = get_mobile_carrier($formatted);
            if (!in_array($carrier, ['Globe/TM', 'DITO'], true)) {
                $carrierName = $carrier ?: 'Unsupported Network';
                $_SESSION['error_message'] = "SMS verification is restricted to Globe, TM, and DITO networks only (Detected: {$carrierName}). For Smart, TNT, or other networks, please switch to Gmail / Email verification.";
                redirect(base_url('client/verify'));
            }

            $target = $formatted;
            $network = $carrier;
        } elseif ($channel === 'email') {
            $email = trim((string) ($_POST['email'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error_message'] = "Please enter a valid email address (e.g., username@gmail.com).";
                redirect(base_url('client/verify'));
            }
            $target = strtolower($email);
            $network = 'Email';
        } else {
            $_SESSION['error_message'] = "Invalid verification method selected.";
            redirect(base_url('client/verify'));
        }

        // Server-side limits that do not depend on the visitor's cookies:
        // one code per minute and 3 per hour for any one phone/email, so nobody can flood a victim.
        if (!rate_limit_key_allow('otp-target-minute', $target, 1, 60)
            || !rate_limit_key_allow('otp-target-hour', $target, 3, 3600)) {
            audit_event(null, 'OTP_TARGET_THROTTLED', ['channel' => $channel]);
            $_SESSION['error_message'] = "A code was already sent to that " . ($channel === 'sms' ? 'number' : 'email address') . " recently. Please wait a few minutes before asking for another.";
            redirect(base_url('client/verify'));
        }

        // Generate 6-digit OTP code
        $otp = (string) random_int(100000, 999999);
        $otpHash = otp_hash($otp, $target);
        $expiresAt = time() + 600; // 10 minutes

        $_SESSION['pending_otp'] = [
            'target' => $target,
            'channel' => $channel,
            'network' => $network,
            'hash' => $otpHash,
            'expires_at' => $expiresAt,
            'attempts' => 0,
        ];
        $_SESSION['otp_last_sent_at'] = time();

        // Save to database
        try {
            $db = get_db_connection();
            $ip = get_client_ip();
            $stmt = $db->prepare("INSERT INTO otp_verifications (target, channel, network, otp_hash, expires_at, ip_address) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), ?)");
            if ($stmt) {
                $stmt->bind_param("sssss", $target, $channel, $network, $otpHash, $ip);
                $stmt->execute();
            }
        } catch (\Throwable $e) {
            error_log("Failed to log OTP in database: " . $e->getMessage());
        }

        // Send OTP
        if ($channel === 'sms') {
            send_otp_sms($target, $otp);
            $_SESSION['success_message'] = "Verification code sent to {$target} ({$network}). Please enter the 6-digit code below.";
        } else {
            send_otp_email($target, $otp);
            $_SESSION['success_message'] = "Verification code sent to {$target}. Please check your inbox or spam folder.";
        }

        redirect(base_url('client/verify'));
    }

    public function resetOtp() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['pending_otp']);
        redirect(base_url('client/verify'));
    }

    public function educational() {
        $this->requireApplyAccess('educational');
        $title = "Educational Assistance";
        $request_type = "educational";
        require_once APP_PATH . '/views/client/submit_request.php';
    }

    public function medical() {
        $this->requireApplyAccess('medical');
        $title = "Medical Assistance";
        $request_type = "medical";
        require_once APP_PATH . '/views/client/submit_request.php';
    }

    public function burial() {
        $this->requireApplyAccess('burial');
        $title = "Burial Assistance";
        $request_type = "burial";
        require_once APP_PATH . '/views/client/submit_request.php';
    }

    public function employment() {
        $this->requireApplyAccess('employment');
        $title = "Employment Assistance";
        $request_type = "employment";
        require_once APP_PATH . '/views/client/submit_request.php';
    }

    public function transportation() {
        $this->requireApplyAccess('transportation');
        $title = "Transportation Assistance";
        $request_type = "transportation";
        require_once APP_PATH . '/views/client/submit_request.php';
    }

    public function submit() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                redirect(base_url('client'));
            }

            $allowedRequestTypes = ['educational', 'medical', 'burial', 'employment', 'transportation'];
            $request_type = is_string($_POST['request_type'] ?? null) ? $_POST['request_type'] : '';
            if (!in_array($request_type, $allowedRequestTypes, true)) {
                $_SESSION['error_message'] = 'Invalid assistance program selected.';
                redirect(base_url('client'));
            }
            $this->requireApplyAccess($request_type);

            require_once APP_PATH . '/models/Request.php';
            $requestModel = new Request();

            $firstname = is_string($_POST['firstname'] ?? null) ? trim($_POST['firstname']) : '';
            $middlename = is_string($_POST['middlename'] ?? null) ? trim($_POST['middlename']) : '';
            $lastname = is_string($_POST['lastname'] ?? null) ? trim($_POST['lastname']) : '';
            $fullname = trim($firstname . (empty($middlename) ? "" : " " . $middlename) . " " . $lastname);
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';

            if ($email !== '' && $requestModel->hasDuplicateActiveRequestByEmail($email, $request_type)) {
                $_SESSION['error_message'] = "You already have a pending or approved " . ucfirst($request_type) . " request. Please wait for it to be resolved before submitting a new one.";
                redirect(base_url('client/' . $request_type));
            }

            $details = $this->sanitizeDetails($_POST);

            $validationRules = [
                'firstname' => ['required' => true, 'max_length' => 100],
                'lastname' => ['required' => true, 'max_length' => 100],
                'request_type' => ['required' => true],
                'contact' => ['required' => true, 'min_length' => 11, 'max_length' => 11],
            ];
            if ($email !== '') {
                $validationRules['email'] = ['email' => true, 'max_length' => 254];
            }
            $validation_errors = validate_input($_POST, $validationRules);
            if ($validation_errors) {
                $_SESSION['error_message'] = implode(' ', $validation_errors);
                redirect(base_url('client/' . $request_type));
            }

            // The phone number or email that passed the one-time code must be the one on the form.
            if (!empty($_SESSION['client_otp_verified'])) {
                require_once APP_PATH . '/helpers/sms.php';
                $verifiedChannel = (string) ($_SESSION['client_verified_channel'] ?? '');
                $verifiedTarget = (string) ($_SESSION['client_verified_target'] ?? '');
                if ($verifiedChannel === 'sms') {
                    $submittedTarget = format_ph_number((string) ($_POST['contact'] ?? ''));
                    if ($verifiedTarget === '' || !hash_equals(strtolower($verifiedTarget), strtolower($submittedTarget))) {
                        audit_event(null, 'SUBMIT_IDENTITY_MISMATCH', ['type' => $request_type]);
                        $_SESSION['error_message'] = 'Please use the same mobile number you verified with the code.';
                        redirect(base_url('client/' . $request_type));
                    }
                } elseif ($email !== '' && ($verifiedTarget === '' || !hash_equals(strtolower($verifiedTarget), strtolower($email)))) {
                    audit_event(null, 'SUBMIT_IDENTITY_MISMATCH', ['type' => $request_type]);
                    $_SESSION['error_message'] = 'Please use the same email address you verified with the code, or leave Email Address blank.';
                    redirect(base_url('client/' . $request_type));
                }
            }

            $uploadDir = ROOT_PATH . '/storage/uploads/requests/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0750, true);
            }
            $maxSize = 10 * 1024 * 1024; // 10MB per file
            require_once APP_PATH . '/helpers/pdf_compiler.php';

            // Files saved so far; removed again if the submission does not complete.
            $savedFiles = [];
            $cleanupFiles = function () use (&$savedFiles) {
                foreach ($savedFiles as $f) {
                    @unlink($f);
                }
            };

            if (count($_FILES) > 10) {
                $_SESSION['error_message'] = 'Too many files were attached.';
                redirect(base_url('client/' . $request_type));
            }

            foreach ($_FILES as $key => $file) {
                if (!is_string($key) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', $key) || !is_array($file) || !is_int($file['error'] ?? null)) {
                    $cleanupFiles();
                    $_SESSION['error_message'] = 'One of the attached files was not valid.';
                    redirect(base_url('client/' . $request_type));
                }
                if ($file['error'] === UPLOAD_ERR_OK) {
                    $hardCeiling = 50 * 1024 * 1024; // 50MB absolute safety ceiling before reduction
                    if (!is_uploaded_file($file['tmp_name']) || $file['size'] <= 0 || $file['size'] > $hardCeiling) {
                        $cleanupFiles();
                        $_SESSION['error_message'] = "File too large for $key.";
                        redirect(base_url('client/' . $request_type));
                    }
                    $classified = pdf_classify_file($file['tmp_name']);
                    if ($classified === null) {
                        $cleanupFiles();
                        $_SESSION['error_message'] = "Invalid file for $key. Please upload a photo, a PDF, or a Word document.";
                        redirect(base_url('client/' . $request_type));
                    }
                    $ext = $classified['ext'];
                    $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $key);
                    $newName = $request_type . '_' . bin2hex(random_bytes(16)) . '_' . $safeKey . '.' . $ext;
                    $targetPath = $uploadDir . $newName;

                    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                        if (filesize($targetPath) > $maxSize) {
                            $reduced = pdf_reduce_file_to_limit($targetPath, $classified, $maxSize);
                            if (!$reduced || filesize($targetPath) > $maxSize) {
                                @unlink($targetPath);
                                $cleanupFiles();
                                $_SESSION['error_message'] = "File too large for $key (max 10 MB) and could not be automatically reduced.";
                                redirect(base_url('client/' . $request_type));
                            }
                            if ($classified['ext'] !== $ext) {
                                $ext = $classified['ext'];
                                $renamedName = $request_type . '_' . bin2hex(random_bytes(16)) . '_' . $safeKey . '.' . $ext;
                                $renamedPath = $uploadDir . $renamedName;
                                if (@rename($targetPath, $renamedPath)) {
                                    $newName = $renamedName;
                                    $targetPath = $renamedPath;
                                }
                            }
                        }
                        if (function_exists('crypto_encrypt_file_in_place') && !crypto_encrypt_file_in_place($targetPath, 'file')) {
                            @unlink($targetPath);
                            $cleanupFiles();
                            $_SESSION['error_message'] = "Failed to secure uploaded file $key.";
                            redirect(base_url('client/' . $request_type));
                        }
                        $savedFiles[] = $targetPath;
                        $details[$key . '_path'] = 'requests/' . $newName;
                    } else {
                        $cleanupFiles();
                        $_SESSION['error_message'] = "Failed to upload $key.";
                        redirect(base_url('client/' . $request_type));
                    }
                } elseif ($file['error'] !== UPLOAD_ERR_NO_FILE) {
                    $cleanupFiles();
                    $errorMsg = "File upload error for $key.";
                    if ($file['error'] === UPLOAD_ERR_INI_SIZE) {
                        $maxSizeStr = ini_get('upload_max_filesize');
                        $errorMsg = "The uploaded file for $key exceeds the maximum allowed size ($maxSizeStr). Please upload a smaller file.";
                    }
                    $_SESSION['error_message'] = $errorMsg;
                    redirect(base_url('client/' . $request_type));
                }
            }

            $reference_number = strtoupper(bin2hex(random_bytes(5)));

            $data = [
                'reference_number' => $reference_number,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'fullname' => $fullname,
                'email' => $email,
                'request_type' => $request_type,
                'details' => $details,
            ];

            if ($requestModel->create($data)) {
                $createdRequest = $requestModel->getByReferenceNumber($reference_number);
                if (!empty($createdRequest[0]['id'])) {
                    session_regenerate_id(true);
                    audit_event(null, 'REQUEST_SUBMITTED', ['type' => $request_type, 'reference' => $reference_number], 'request', (int) $createdRequest[0]['id']);
                    $this->authorizeRequestForSession((int) $createdRequest[0]['id']);
                    $this->compileApplicationPdf($createdRequest[0]);
                }
                $_SESSION['success_message'] = "Your request has been submitted successfully! Your Reference Number is: " . $reference_number . ". Please save this number to track your request.";
                $_SESSION['track_reference_once'] = $reference_number;
                redirect(base_url('client/track'));
            }
            $cleanupFiles();
            $_SESSION['error_message'] = "There was an error processing your request. Please try again.";
            redirect(base_url('client/' . $request_type));
        } catch (Throwable $e) {
            error_log("Error in RequestController::submit: " . $e->getMessage());
            $_SESSION['error_message'] = 'A system error occurred. Please try again later.';
            redirect(base_url('client/' . ($request_type ?? 'educational')));
        }
    }

    /**
     * Keep only simple text answers from the form. Anything that could change how the
     * data is stored (odd key names, arrays, forged file paths, huge values) is dropped.
     */
    private function sanitizeDetails(array $post): array {
        $reserved = ['firstname', 'middlename', 'lastname', 'email', 'request_type', 'csrf_token', 'dob',
                     'id', 'request_id', 'created_at', 'updated_at', 'status', 'reference_number', 'user_id'];
        $clean = [];
        foreach ($post as $key => $value) {
            if (!is_string($key) || !preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $key)) {
                continue;
            }
            if (in_array($key, $reserved, true) || preg_match('/_path$/', $key) || !is_string($value)) {
                continue;
            }
            $clean[$key] = mb_substr(trim($value), 0, 5000);
        }
        return $clean;
    }

    public function proof() {
        $requestId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$requestId) {
            http_response_code(400);
            exit('Request identifier is missing.');
        }

        require_once APP_PATH . '/models/Request.php';
        $requestModel = new Request();
        $request = $requestModel->getById((int) $requestId);
        $id = $request ? $request['id'] : 0;

        if (!$request) {
            $_SESSION['error_message'] = "Request not found.";
            redirect(base_url('client/track'));
        }

        if (!$this->canAccessRequest((int) $id)) {
            $_SESSION['error_message'] = 'Verify your email, category, and reference number before viewing the approval notice.';
            redirect(base_url('client/details'));
        }
        
        if ($request['status'] !== 'approved') {
            $_SESSION['error_message'] = "This application is currently in " . strtoupper($request['status']) . " status. You can only view and print the Proof of Approval once it has been fully APPROVED by the Communifund Assistance System administrator.";
            redirect(base_url('client/track'));
        }

        $title = "Proof of Approval - #" . str_pad($id, 6, '0', STR_PAD_LEFT);
        require_once APP_PATH . '/views/client/proof_of_approval.php';
    }

    public function document() {
        $requestId = filter_var($_GET['request_id'] ?? null, FILTER_VALIDATE_INT);
        $field = is_string($_GET['field'] ?? null) ? $_GET['field'] : '';
        if (!$requestId || !preg_match('/^[A-Za-z0-9_-]+_path$/', $field) || !$this->canAccessRequest((int) $requestId)) {
            http_response_code(403);
            exit('Document access denied.');
        }

        require_once APP_PATH . '/models/Request.php';
        $request = (new Request())->getById((int) $requestId);
        $details = json_decode($request['details'] ?? '{}', true);
        $storedPath = is_array($details) && is_string($details[$field] ?? null) ? $details[$field] : '';
        $filename = basename($storedPath);
        if ($filename === '' || $filename !== basename(str_replace('\\', '/', $storedPath))) {
            http_response_code(404);
            exit('Document not found.');
        }

        $candidates = [
            ROOT_PATH . '/storage/uploads/requests/' . $filename,
            ROOT_PATH . '/public/uploads/requests/' . $filename,
        ];
        $file = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $file = $candidate;
                break;
            }
        }
        if ($file === null) {
            http_response_code(404);
            exit('Document not found.');
        }

        if (admin_session_is_active()) {
            audit_event((int) ($_SESSION['user_id'] ?? 0), 'DOCUMENT_DOWNLOADED', ['field' => $field], 'request', (int) $requestId);
        }
        $bytes = function_exists('crypto_decrypt_file_to_string')
            ? crypto_decrypt_file_to_string($file, 'file')
            : @file_get_contents($file);
        if ($bytes === null || $bytes === false) {
            http_response_code(500);
            exit('Document could not be read.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';
        $inlineAllowed = isset($_GET['inline']) && $_GET['inline'] === '1'
            && admin_session_is_active()
            && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true);
        $disposition = $inlineAllowed ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime);
        header("Content-Disposition: {$disposition}; filename*=UTF-8''" . rawurlencode($filename));
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    }

    /** Build the single compiled PDF for a new application. Never blocks the submission. */
    private function compileApplicationPdf(array $request): void {
        try {
            require_once APP_PATH . '/helpers/pdf_compiler.php';
            $result = pdf_compile_application($request);
            if (!$result['ok']) {
                error_log('Application PDF not created for ' . ($request['reference_number'] ?? '?') . ': ' . ($result['error'] ?? 'unknown error'));
            }
        } catch (\Throwable $e) {
            error_log('Application PDF error: ' . $e->getMessage());
        }
    }

    /** Download the application compiled into one PDF (admin, or an applicant verified in this session). */
    public function applicationPdf() {
        $requestId = filter_var($_GET['request_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$requestId || !$this->canAccessRequest((int) $requestId)) {
            http_response_code(403);
            exit('Access denied.');
        }

        require_once APP_PATH . '/models/Request.php';
        require_once APP_PATH . '/helpers/pdf_compiler.php';
        $request = (new Request())->getRawById((int) $requestId);
        $path = $request ? pdf_compiled_path((string) $request['reference_number']) : null;
        if ($path === null) {
            http_response_code(404);
            exit('Application not found.');
        }

        if (!is_file($path)) {
            $result = pdf_compile_application($request);
            if (!$result['ok']) {
                http_response_code(500);
                exit('The PDF could not be created right now. Please try again later.');
            }
        }

        if (admin_session_is_active()) {
            audit_event((int) ($_SESSION['user_id'] ?? 0), 'DOCUMENT_DOWNLOADED', ['field' => 'application_pdf'], 'request', (int) $requestId);
        }
        $bytes = function_exists('crypto_decrypt_file_to_string')
            ? crypto_decrypt_file_to_string($path, 'file')
            : @file_get_contents($path);
        if ($bytes === null || $bytes === false) {
            http_response_code(500);
            exit('The PDF could not be read right now.');
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Application_' . $request['reference_number'] . '.pdf"');
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    }

    private function authorizeRequestForSession(int $requestId): void {
        $_SESSION['authorized_requests'][$requestId] = time() + 1800;
    }

    private function canAccessRequest(int $requestId): bool {
        if (admin_session_is_active()) {
            return true;
        }
        $expiresAt = $_SESSION['authorized_requests'][$requestId] ?? 0;
        if (!is_int($expiresAt) || $expiresAt < time()) {
            unset($_SESSION['authorized_requests'][$requestId]);
            return false;
        }
        return true;
    }

    public function announcementsAjax() {
        header('Content-Type: application/json');
        
        require_once APP_PATH . '/models/Announcement.php';
        $announcementModel = new Announcement();
        $announcementsRes = $announcementModel->getAll(10); // Fetch top 10
        
        $announcements = [];
        $unreadCount = 0; // We can't really track unread for anonymous users, but we can show recent ones
        
        if ($announcementsRes) {
            foreach ($announcementsRes as $row) {
                if ($row['audience'] === 'All Beneficiaries') {
                    $time = date('M d, g:i A', strtotime($row['created_at']));
                    $row['time'] = $time;
                    $row['is_read'] = 1; // Mark read so they don't look unread, or 0 if we want them highlighted
                    $announcements[] = $row;
                }
            }
        }
        
        // Let's just say there are 0 "unread" badge notifications for anonymous, or we can highlight all of them.
        // We'll leave unreadCount 0 so the red badge doesn't stay permanently for anonymous users.
        
        echo json_encode([
            'status' => 'success',
            'unreadCount' => 0,
            'notifications' => $announcements
        ]);
        exit;
    }

    public function submitContact() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(base_url('client/contact'));
        }

        require_once APP_PATH . '/models/Inquiry.php';
        $inquiryModel = new Inquiry();

        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $subject = is_string($_POST['subject'] ?? null) ? trim($_POST['subject']) : '';
        $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === ''
            || strlen($name) > 150 || strlen($email) > 254 || strlen($subject) > 200 || strlen($message) > 5000) {
            $_SESSION['error_message'] = "Please fill in all required fields.";
            redirect(base_url('client/contact'));
        }

        $data = [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message
        ];

        if ($inquiryModel->create($data)) {
            $_SESSION['success_message'] = "Your message has been sent successfully. We will get back to you soon!";
        } else {
            $_SESSION['error_message'] = "Failed to send your message. Please try again later.";
        }

        redirect(base_url('client/contact'));
    }
}

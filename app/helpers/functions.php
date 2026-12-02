<?php
/**
 * Global Helper Functions
 */

/**
 * Redirect to a given URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Base URL helper
 */
function base_url($path = '') {
    $script_name = $_SERVER['SCRIPT_NAME'];
    $base_dir = str_replace('\\', '/', dirname($script_name));
    if ($base_dir === '/') $base_dir = '';
    
    return '/' . ltrim(rtrim($base_dir, '/') . "/" . ltrim($path, '/'), '/');
}




/**
 * Asset URL helper
 */
function asset_url($path = '') {
    return base_url('assets/' . ltrim($path, '/'));
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validate_csrf_token($token) {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Reference numbers: 16 hex characters for new requests, 10 for older ones.
 */
function is_reference_number($value) {
    return is_string($value) && preg_match('/^(?:[A-F0-9]{10}|[A-F0-9]{16})$/', $value) === 1;
}

/**
 * Validate input data
 */
function validate_input($data, $rules) {
    $errors = [];
    foreach ($rules as $field => $rule) {
        $value = $data[$field] ?? '';
        if (isset($rule['required']) && $rule['required'] && empty($value)) {
            $errors[] = "$field is required.";
        }
        if (isset($rule['email']) && $rule['email'] && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "$field must be a valid email.";
        }
        if (!is_string($value) && !is_numeric($value)) {
            $errors[] = "$field is not valid.";
            continue;
        }
        $value = (string) $value;
        if (isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
            $errors[] = "$field must be at least {$rule['min_length']} characters.";
        }
        if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
            $errors[] = "$field must be at most {$rule['max_length']} characters.";
        }
    }
    return $errors;
}

/**
 * Get status badge CSS classes
 */
function getStatusBadgeClass($status) {
    $statusColors = [
        'pending' => 'bg-amber-100 text-amber-900',
        'approved' => 'bg-emerald-100 text-emerald-900',
        'rejected' => 'bg-red-100 text-red-900',
        'completed' => 'bg-blue-100 text-blue-900',
    ];
    return $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
}

/**
 * Get status icon
 */
function getStatusIcon($status) {
    $statusIcons = [
        'pending' => 'fa-clock',
        'approved' => 'fa-check-circle',
        'rejected' => 'fa-times-circle',
        'completed' => 'fa-check-double'
    ];
    return $statusIcons[$status] ?? 'fa-question-circle';
}

/**
 * Format date in consistent format
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

/**
 * Format number with thousands separator
 */
function formatNumber($number) {
    return number_format($number);
}

/**
 * Prevent spreadsheet applications from interpreting exported user data as a formula.
 */
function spreadsheet_safe_value($value) {
    $value = is_scalar($value) || $value === null ? (string) $value : '';
    if ($value !== '' && preg_match('/^[\s]*[=+\-@]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

/**
 * Maintenance flag: storage/maintenance.flag contents "1" when enabled (admin settings).
 */
function is_maintenance_mode() {
    $f = ROOT_PATH . '/storage/maintenance.flag';
    return file_exists($f) && trim((string) file_get_contents($f)) === '1';
}

/**
 * Block public/beneficiary area; admins and login still work.
 */
function maintenance_should_block_path($path) {
    if (!is_maintenance_mode()) {
        return false;
    }
    if ($path === '/login' || $path === '/logout' || $path === '/register') {
        return false;
    }
    if (strpos($path, '/admin') === 0) {
        return false;
    }
    return true;
}

/**
 * Beneficiary unlocked program applications (referral + PIN after admin approval).
 */
function client_has_program_apply_access() {
    if (!empty($_SESSION['beneficiary_program_access'])) {
        return true;
    }
    // A verified phone/email is valid for 2 hours.
    return !empty($_SESSION['client_otp_verified'])
        && (time() - (int) ($_SESSION['client_otp_verified_at'] ?? 0)) <= 7200;
}

/**
 * Turn application detail JSON into labeled rows for admin UI (files vs text).
 *
 * @return array<int, array{label:string,value:string,type:string,href?:string}>
 */
function program_detail_display_rows($details_json, $request_id = 0) {
    $data = json_decode($details_json ?? '{}', true);
    if (!is_array($data)) {
        return [];
    }

    static $labelMap = [
        'firstname' => 'First Name',
        'middlename' => 'Middle Name',
        'lastname' => 'Last Name',
        'age' => 'Age',
        'sex' => 'Sex',
        'contact' => 'Contact number',
        'address' => 'Address',
        'school' => 'School',
        'schoolType' => 'School type',
        'enrollment' => 'Enrollment document',
        'registration' => 'Registration document',
        'indigency' => 'Indigency document',
        'schoolid' => 'School ID document',
        'validid' => 'Valid ID document',
        'grades' => 'Grades document',
        'statement' => 'Statement document',
        'employmentType' => 'Employment type',
        'patientName' => 'Patient name',
        'patientAge' => 'Patient age',
        'patientSex' => 'Patient sex',
        'medicalCertificate' => 'Medical certificate',
        'barangayIndigency' => 'Barangay indigency',
        'validId1' => 'Valid ID (1)',
        'validId2' => 'Valid ID (2)',
        'hospitalBill' => 'Hospital bill',
        'authorization' => 'Authorization',
        'letterRequest' => 'Letter of request',
        'socialCaseStudy' => 'Social case study',
        'deceasedName' => 'Deceased name',
        'deceasedAge' => 'Deceased age',
        'deceasedSex' => 'Deceased sex',
        'dateOfDeath' => 'Date of death',
        'placeOfDeath' => 'Place of death',
        'causeOfDeath' => 'Cause of death',
        'deathCertificate' => 'Death certificate',
        'pds' => 'PDS',
        'resume' => 'Résumé',
        'recommendation' => 'Recommendation',
        'endorsement' => 'Endorsement',
        'purpose' => 'Purpose',
        'destination' => 'Destination',
        'travelDate' => 'Travel date',
        'driverName' => 'Driver name',
        'driverContact' => 'Driver contact',
        'driverLicense' => 'Driver license',
        'assistance_type' => 'Assistance type',
    ];

    $rows = [];
    foreach ($data as $key => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $isPath = is_string($key) && substr($key, -5) === '_path';
        if ($isPath) {
            $base = substr($key, 0, -5);
            $label = $labelMap[$base] ?? ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', str_replace('_', ' ', $base)));
            $file = is_string($value) ? $value : '';
            $rows[] = [
                'label' => trim($label) . ' (document)',
                'value' => $file,
                'type' => 'file',
                'href' => ($file !== '' && $request_id)
                    ? base_url('client/document?request_id=' . (int) $request_id . '&field=' . rawurlencode($key))
                    : '',
            ];
        } else {
            $lbl = $labelMap[$key] ?? ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', str_replace('_', ' ', $key)));
            $rows[] = [
                'label' => trim($lbl),
                'value' => is_scalar($value) ? (string) $value : json_encode($value),
                'type' => 'text',
            ];
        }
    }
    return $rows;
}

/**
 * Check if there are any active announcements
 */
function has_announcements() {
    $db = get_db_connection();
    $result = $db->query("SELECT id FROM announcements LIMIT 1");
    $has = $result && $result->num_rows > 0;
    $db->close();
    return $has;
}

/**
 * Safely retrieve client IP address
 */
if (!function_exists('get_client_ip')) {
    function get_client_ip() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return filter_var($ip, FILTER_VALIDATE_IP) ?: '0.0.0.0';
    }
}

/**
 * Retrieve the active Facilitator/Admin contact info (email, phone, name, office)
 * from the database so public Contact Us and Footer always stay in sync.
 */
if (!function_exists('get_admin_contact_info')) {
    function get_admin_contact_info(): array {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $cached = [
            'fullname' => 'SSFO Facilitator',
            'email' => 'support@communifund.gov',
            'phone' => 'Not set',
            'office' => "Support Services Facilitator's Office",
        ];
        try {
            if (!function_exists('get_db_connection')) {
                return $cached;
            }
            $db = get_db_connection();
            $sql = "SELECT u.fullname, u.email, u.phone AS user_phone, a.phone AS info_phone, a.department
                    FROM users u
                    LEFT JOIN admin_info a ON a.user_id = u.id
                    WHERE u.role = 'admin'
                    ORDER BY u.id ASC
                    LIMIT 1";
            $res = $db->query($sql);
            if ($res && ($row = $res->fetch_assoc())) {
                if (!empty(trim((string) ($row['fullname'] ?? '')))) {
                    $cached['fullname'] = trim((string) $row['fullname']);
                }
                if (!empty(trim((string) ($row['email'] ?? '')))) {
                    $cached['email'] = trim((string) $row['email']);
                }
                $phone = trim((string) ($row['info_phone'] ?? ''));
                if ($phone === '') {
                    $phone = trim((string) ($row['user_phone'] ?? ''));
                }
                if ($phone !== '') {
                    $cached['phone'] = $phone;
                }
                if (!empty(trim((string) ($row['department'] ?? '')))) {
                    $cached['office'] = trim((string) $row['department']);
                }
            }
        } catch (\Throwable $e) {
            error_log('get_admin_contact_info error: ' . $e->getMessage());
        }
        return $cached;
    }
}



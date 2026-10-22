<?php
/**
 * Rate Limiting Middleware
 * Prevents brute force attacks and resource exhaustion
 */

define('RATE_LIMIT_STORAGE_PATH', ROOT_PATH . '/storage/rate_limits/');

function rate_limit_middleware() {
    // Create storage directory if needed
    if (!is_dir(RATE_LIMIT_STORAGE_PATH)) {
        mkdir(RATE_LIMIT_STORAGE_PATH, 0755, true);
    }
    
    $ip = get_client_ip();
    $endpoint = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    
    // Different limits for different endpoints
    $limits = get_rate_limit_config();
    $limit_key = get_endpoint_limit_key($endpoint);
    
    if (!isset($limits[$limit_key])) {
        return; // No rate limiting for this endpoint
    }

    // Page views should not consume form-submission limits.
    if ($limit_key !== 'api' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    
    $config = $limits[$limit_key];
    $max_requests = $config['requests'];
    $time_window = $config['window'];
    
    $file = RATE_LIMIT_STORAGE_PATH . md5($ip . $limit_key) . '.json';
    $data = [];
    $handle = fopen($file, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) fclose($handle);
        error_log('Rate limiter storage is unavailable; rejecting request safely.');
        http_response_code(503);
        exit('Service temporarily unavailable.');
    }
    rewind($handle);
    $stored = stream_get_contents($handle);
    if (is_string($stored) && $stored !== '') {
        $data = json_decode($stored, true);
        if (!is_array($data)) {
            $data = [];
        }
    }
    
    $now = time();
    $window_start = $now - $time_window;
    
    // Clean old requests outside the time window
    $data['requests'] = array_filter(
        $data['requests'] ?? [],
        function($timestamp) use ($window_start) {
            return $timestamp > $window_start;
        }
    );
    
    // Check if limit exceeded
    if (count($data['requests']) >= $max_requests) {
        flock($handle, LOCK_UN);
        fclose($handle);
        http_response_code(429); // Too Many Requests
        header('Retry-After: ' . $time_window);
        die('Too many requests. Please try again later.');
    }
    
    // Add current request
    $data['requests'][] = $now;
    
    // Save updated data
    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($data));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    
    // Clean up old files (older than 24 hours)
    cleanup_old_rate_limit_files();
}

if (!function_exists('get_client_ip')) {
    function get_client_ip() {
        // Forwarding headers are client-controlled unless a trusted proxy list is
        // configured. REMOTE_ADDR cannot be spoofed through a normal HTTP header.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return filter_var($ip, FILTER_VALIDATE_IP) ?: '0.0.0.0';
    }
}

function get_rate_limit_config() {
    return [
        'login' => ['requests' => 12, 'window' => 900],          // 12 per 15 min per IP (password step + code step); per-account lockout is stricter
        'register' => ['requests' => 3, 'window' => 3600],       // 3 per hour
        'unlock-programs' => ['requests' => 10, 'window' => 300], // 10 per 5 minutes
        'otp-send' => ['requests' => 5, 'window' => 600],        // 5 OTP requests per 10 minutes
        'otp-verify' => ['requests' => 10, 'window' => 300],     // 10 verify attempts per 5 minutes
        'api' => ['requests' => 100, 'window' => 3600],          // 100 per hour
        'contact' => ['requests' => 5, 'window' => 3600],        // 5 per hour
        'submission' => ['requests' => 10, 'window' => 3600],    // 10 per hour
        'lookup' => ['requests' => 30, 'window' => 900],         // 30 per 15 minutes
    ];
}

function get_endpoint_limit_key($endpoint) {
    if (strpos($endpoint, 'login') !== false) {
        return 'login';
    } elseif (strpos($endpoint, 'register') !== false) {
        return 'register';
    } elseif (strpos($endpoint, 'send-otp') !== false || strpos($endpoint, '/client/verify/send') !== false) {
        return 'otp-send';
    } elseif (strpos($endpoint, 'verify') !== false || strpos($endpoint, 'unlock-programs') !== false) {
        return 'otp-verify';
    } elseif (strpos($endpoint, '/api/') !== false) {
        return 'api';
    } elseif (strpos($endpoint, 'contact') !== false) {
        return 'contact';
    } elseif (strpos($endpoint, '/client/submit') !== false) {
        return 'submission';
    } elseif (strpos($endpoint, '/client/track') !== false || strpos($endpoint, '/client/details') !== false) {
        return 'lookup';
    } elseif (strpos($endpoint, '/client/document') !== false || strpos($endpoint, '/client/application-pdf') !== false) {
        return 'api';
    }
    return null;
}

function cleanup_old_rate_limit_files() {
    $files = glob(RATE_LIMIT_STORAGE_PATH . '*.json');
    $now = time();
    $max_age = 86400; // 24 hours
    
    foreach ($files as $file) {
        if ($now - filemtime($file) > $max_age) {
            unlink($file);
        }
    }
}

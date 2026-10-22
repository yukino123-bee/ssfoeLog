<?php
/**
 * Security Headers Middleware
 * Sets important HTTP security headers to protect against common attacks
 */

/** True when the request arrived over HTTPS, directly or through a trusted proxy. */
function request_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $proxies = array_values(array_filter(array_map('trim', explode(',', getenv('TRUSTED_PROXIES') ?: ''))));
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', $proxies, true)
        && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function security_headers_middleware() {
    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Prevent clickjacking
    header('X-Frame-Options: DENY');
    
    // The legacy XSS auditor is obsolete and can itself cause leaks; disable it.
    header('X-XSS-Protection: 0');

    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy - Strict
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline'; " .
           "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
           "img-src 'self' data: https:; " .
           "font-src 'self' https://fonts.gstatic.com; " .
           "connect-src 'self'; " .
           "frame-ancestors 'none'; " .
           "base-uri 'self'; " .
           "form-action 'self'; " .
           "object-src 'none'";
    
    header('Content-Security-Policy: ' . $csp);
    
    // HTTPS Strict Transport Security (1 year, includeSubDomains)
    if (request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
    
    // Permissions Policy (formerly Feature Policy)
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
    
    // Disable caching for sensitive pages
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // X-Content-Type-Options
    header('X-Content-Type-Options: nosniff');
}

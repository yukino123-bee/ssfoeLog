<?php
/**
 * Data Encryption at Rest Helper (AES-256-GCM)
 *
 * Encrypts sensitive database fields (JSON details), uploaded applicant documents,
 * compiled PDFs, and database backups using authenticated encryption (AES-256-GCM).
 * All readers are backward-compatible with legacy plaintext records and files.
 */

const CRYPTO_CIPHER = 'aes-256-gcm';
const CRYPTO_STRING_PREFIX = 'enc:v1:';
const CRYPTO_FILE_MAGIC = "CASENC1\0";
const CRYPTO_IV_LEN = 12;
const CRYPTO_TAG_LEN = 16;

/** True when encryption at rest is enabled (defaults to true). */
function crypto_encryption_enabled(): bool {
    if (!function_exists('openssl_encrypt')) {
        return false;
    }
    if (function_exists('app_env')) {
        return filter_var(app_env('DATA_ENCRYPTION_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN);
    }
    return true;
}

/** Derive a 32-byte domain-separated subkey from app_secret_key(). */
function crypto_subkey(string $context): string {
    return hash_hmac('sha256', 'cas-enc-v1|' . $context, app_secret_key(), true);
}

/** True when a string value already has the encrypted envelope prefix. */
function crypto_is_encrypted_string(?string $value): bool {
    return is_string($value) && strpos($value, CRYPTO_STRING_PREFIX) === 0;
}

/** Encrypt a UTF-8 string into an authenticated envelope. */
function crypto_encrypt_string(string $plaintext, string $context = 'db-field'): string {
    if (!crypto_encryption_enabled() || $plaintext === '' || crypto_is_encrypted_string($plaintext)) {
        return $plaintext;
    }

    $iv = random_bytes(CRYPTO_IV_LEN);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $plaintext,
        CRYPTO_CIPHER,
        crypto_subkey($context),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        $context,
        CRYPTO_TAG_LEN
    );

    if ($ciphertext === false || strlen($tag) !== CRYPTO_TAG_LEN) {
        throw new RuntimeException('Failed to encrypt sensitive data.');
    }

    return CRYPTO_STRING_PREFIX . base64_encode($iv . $tag . $ciphertext);
}

/**
 * Decrypt an encrypted string envelope.
 * Legacy plaintext values (without the prefix) are returned unchanged.
 */
function crypto_decrypt_string(?string $value, string $context = 'db-field'): string {
    if (!is_string($value) || $value === '') {
        return '';
    }
    if (!crypto_is_encrypted_string($value)) {
        return $value;
    }

    $raw = base64_decode(substr($value, strlen(CRYPTO_STRING_PREFIX)), true);
    if (!is_string($raw) || strlen($raw) < CRYPTO_IV_LEN + CRYPTO_TAG_LEN) {
        error_log('crypto_decrypt_string: malformed ciphertext envelope.');
        return '';
    }

    $iv = substr($raw, 0, CRYPTO_IV_LEN);
    $tag = substr($raw, CRYPTO_IV_LEN, CRYPTO_TAG_LEN);
    $ciphertext = substr($raw, CRYPTO_IV_LEN + CRYPTO_TAG_LEN);

    $plaintext = openssl_decrypt(
        $ciphertext,
        CRYPTO_CIPHER,
        crypto_subkey($context),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        $context
    );

    if ($plaintext === false) {
        error_log('crypto_decrypt_string: authentication tag verification failed.');
        return '';
    }

    return $plaintext;
}

/** True when a file on disk begins with the CASENC1 magic header. */
function crypto_is_encrypted_file(string $path): bool {
    if (!is_file($path) || !is_readable($path)) {
        return false;
    }
    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return false;
    }
    $head = (string) fread($fh, strlen(CRYPTO_FILE_MAGIC));
    fclose($fh);
    return $head === CRYPTO_FILE_MAGIC;
}

/** Encrypt raw bytes into the binary file envelope. */
function crypto_encrypt_bytes(string $bytes, string $context = 'file'): string {
    if (!crypto_encryption_enabled()) {
        return $bytes;
    }
    if (strncmp($bytes, CRYPTO_FILE_MAGIC, strlen(CRYPTO_FILE_MAGIC)) === 0) {
        return $bytes;
    }

    $iv = random_bytes(CRYPTO_IV_LEN);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $bytes,
        CRYPTO_CIPHER,
        crypto_subkey($context),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        $context,
        CRYPTO_TAG_LEN
    );

    if ($ciphertext === false || strlen($tag) !== CRYPTO_TAG_LEN) {
        throw new RuntimeException('Failed to encrypt file data.');
    }

    return CRYPTO_FILE_MAGIC . $iv . $tag . $ciphertext;
}

/**
 * Decrypt raw bytes from a binary file envelope.
 * Returns null if decryption/authentication fails; returns legacy plaintext bytes as-is.
 */
function crypto_decrypt_bytes(string $bytes, string $context = 'file'): ?string {
    $magicLen = strlen(CRYPTO_FILE_MAGIC);
    if (strncmp($bytes, CRYPTO_FILE_MAGIC, $magicLen) !== 0) {
        return $bytes;
    }

    if (strlen($bytes) < $magicLen + CRYPTO_IV_LEN + CRYPTO_TAG_LEN) {
        return null;
    }

    $iv = substr($bytes, $magicLen, CRYPTO_IV_LEN);
    $tag = substr($bytes, $magicLen + CRYPTO_IV_LEN, CRYPTO_TAG_LEN);
    $ciphertext = substr($bytes, $magicLen + CRYPTO_IV_LEN + CRYPTO_TAG_LEN);

    $plaintext = openssl_decrypt(
        $ciphertext,
        CRYPTO_CIPHER,
        crypto_subkey($context),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        $context
    );

    return $plaintext === false ? null : $plaintext;
}

/** Encrypt an existing file on disk atomically in place. */
function crypto_encrypt_file_in_place(string $path, string $context = 'file'): bool {
    if (!crypto_encryption_enabled()) {
        return true;
    }
    if (!is_file($path) || crypto_is_encrypted_file($path)) {
        return is_file($path);
    }

    $bytes = @file_get_contents($path);
    if ($bytes === false) {
        return false;
    }

    try {
        $encrypted = crypto_encrypt_bytes($bytes, $context);
    } catch (Throwable $e) {
        error_log('crypto_encrypt_file_in_place failed: ' . $e->getMessage());
        return false;
    }

    $tmp = $path . '.enc.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $encrypted, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }

    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }

    @chmod($path, 0640);
    return true;
}

/** Read a file from disk and transparently decrypt it if encrypted. */
function crypto_decrypt_file_to_string(string $path, string $context = 'file'): ?string {
    if (!is_file($path) || !is_readable($path)) {
        return null;
    }
    $bytes = @file_get_contents($path);
    if ($bytes === false) {
        return null;
    }
    return crypto_decrypt_bytes($bytes, $context);
}

/**
 * Materialize a decrypted temporary copy of an encrypted file inside $tempDir.
 * If the file is already plaintext, returns $path directly (caller should only
 * unlink the returned path when it differs from $path).
 */
function crypto_decrypt_file_to_temp(string $path, string $tempDir, string $context = 'file'): ?string {
    if (!is_file($path) || !is_readable($path)) {
        return null;
    }
    if (!crypto_is_encrypted_file($path)) {
        return $path;
    }

    $plaintext = crypto_decrypt_file_to_string($path, $context);
    if ($plaintext === null) {
        return null;
    }

    if (!is_dir($tempDir)) {
        @mkdir($tempDir, 0750, true);
    }
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    $suffix = $ext !== '' ? '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext) : '';
    $dest = rtrim($tempDir, '/\\') . '/dec_' . bin2hex(random_bytes(8)) . $suffix;

    if (@file_put_contents($dest, $plaintext, LOCK_EX) === false) {
        @unlink($dest);
        return null;
    }
    @chmod($dest, 0600);
    return $dest;
}

<?php
/**
 * Database backup & recovery helpers.
 *
 * Backups are plain .sql files in storage/backups/ written in pure PHP (no mysqldump needed).
 * Format: header "-- CAS-BACKUP v1", then DROP/CREATE/INSERT statements (one per line, string
 * values escaped so no raw newlines), ending with "-- END OF BACKUP". Only files in this format
 * can be restored; every statement is checked against a whitelist before anything is executed.
 */

const BACKUP_HEADER = '-- CAS-BACKUP v1';
const BACKUP_FOOTER = '-- END OF BACKUP';
const BACKUP_MAX_STATEMENT_BYTES = 67108864; // 64 MB per statement
const BACKUP_INSERT_BATCH_ROWS = 100;
const BACKUP_INSERT_BATCH_BYTES = 1048576;

function backup_root_path(): string {
    return defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
}

function backup_dir(): string {
    $dir = backup_root_path() . '/storage/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

function backup_valid_name(string $name): bool {
    return (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,120}\.sql$/', $name);
}

/** Resolve a backup file name to a real path inside the backup directory, or null. */
function backup_path(string $name): ?string {
    if (!backup_valid_name($name)) {
        return null;
    }
    $path = backup_dir() . '/' . $name;
    if (!is_file($path) || is_link($path)) {
        return null;
    }
    $real = realpath($path);
    $base = realpath(backup_dir());
    if ($real === false || $base === false || strpos($real, $base . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }
    return $real;
}

function backup_format_bytes(int $bytes): string {
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB'];
    $value = $bytes / 1024;
    $i = 0;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }
    return number_format($value, $value >= 10 ? 0 : 1) . ' ' . $units[$i];
}

/** Read the first line and the tail of a file to tell whether it is a complete CAS backup. */
function backup_file_info(string $path): array {
    $info = ['complete' => false, 'is_backup' => false, 'tables' => null, 'encrypted' => false];
    $size = @filesize($path);
    if (!$size) {
        return $info;
    }

    if (function_exists('crypto_is_encrypted_file') && crypto_is_encrypted_file($path)) {
        $info['encrypted'] = true;
        $plaintext = crypto_decrypt_file_to_string($path, 'backup');
        if ($plaintext === null || $plaintext === '') {
            return $info;
        }
        $head = substr($plaintext, 0, 2048);
        $tail = substr($plaintext, max(0, strlen($plaintext) - 256));
        $info['is_backup'] = strpos($head, BACKUP_HEADER) === 0;
        if (preg_match('/^-- Tables: (\d+)/m', $head, $m)) {
            $info['tables'] = (int) $m[1];
        }
        $info['complete'] = $info['is_backup'] && strpos($tail, BACKUP_FOOTER) !== false;
        return $info;
    }

    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return $info;
    }
    $head = (string) fread($fh, 2048);
    $info['is_backup'] = strpos($head, BACKUP_HEADER) === 0;
    if (preg_match('/^-- Tables: (\d+)/m', $head, $m)) {
        $info['tables'] = (int) $m[1];
    }
    fseek($fh, max(0, $size - 256));
    $tail = (string) fread($fh, 256);
    fclose($fh);
    $info['complete'] = $info['is_backup'] && strpos($tail, BACKUP_FOOTER) !== false;
    return $info;
}

/** @return array<int, array{name:string,size:int,mtime:int,complete:bool,is_backup:bool,tables:?int,kind:string}> newest first */
function backup_list(): array {
    $items = [];
    foreach (scandir(backup_dir()) ?: [] as $name) {
        if (!backup_valid_name($name)) {
            continue;
        }
        $path = backup_dir() . '/' . $name;
        if (!is_file($path) || is_link($path)) {
            continue;
        }
        $info = backup_file_info($path);
        $kind = 'manual';
        if (strpos($name, 'pre-restore') !== false) {
            $kind = 'pre-restore';
        } elseif (strpos($name, 'scheduled') !== false) {
            $kind = 'scheduled';
        } elseif (strpos($name, 'uploaded') !== false) {
            $kind = 'uploaded';
        }
        $items[] = [
            'name' => $name,
            'size' => (int) filesize($path),
            'mtime' => (int) filemtime($path),
            'complete' => $info['complete'],
            'is_backup' => $info['is_backup'],
            'tables' => $info['tables'],
            'encrypted' => $info['encrypted'],
            'kind' => $kind,
        ];
    }
    usort($items, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return $items;
}

/** Run $fn while holding the backup lock so backups/restores never overlap. */
function backup_with_lock(callable $fn): array {
    $lock = @fopen(backup_dir() . '/.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        if ($lock) {
            fclose($lock);
        }
        return ['ok' => false, 'error' => 'Another backup or restore is already running. Try again in a moment.'];
    }
    @set_time_limit(0);
    ignore_user_abort(true);
    try {
        return $fn();
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function backup_quote_identifier(string $name): string {
    return '`' . str_replace('`', '``', $name) . '`';
}

function backup_sql_value($value, bool $binary, mysqli $db): string {
    if ($value === null) {
        return 'NULL';
    }
    if ($binary) {
        return $value === '' ? "''" : '0x' . bin2hex($value);
    }
    return "'" . $db->real_escape_string((string) $value) . "'";
}

/** Create a backup (caller must hold the lock). */
function backup_write(string $label): array {
    $label = preg_replace('/[^a-z0-9-]/', '', strtolower($label)) ?: 'manual';
    $dir = backup_dir();
    $base = 'cas_backup_' . date('Ymd_His') . '_' . $label;
    $name = $base . '.sql';
    for ($i = 2; file_exists($dir . '/' . $name); $i++) {
        $name = $base . '_' . $i . '.sql';
    }
    $final = $dir . '/' . $name;
    $tmp = $final . '.tmp';

    $fh = null;
    try {
        $db = get_db_connection();
        $db->set_charset('utf8mb4');

        $tables = [];
        $res = $db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        while ($row = $res->fetch_row()) {
            $tables[] = $row[0];
        }
        $res->free();

        $fh = fopen($tmp, 'wb');
        if (!$fh) {
            throw new RuntimeException('Cannot write to the backup folder.');
        }
        $write = function (string $text) use ($fh) {
            if (fwrite($fh, $text) === false) {
                throw new RuntimeException('Failed writing the backup file (disk full?).');
            }
        };

        $write(BACKUP_HEADER . "\n");
        $write('-- Created: ' . date('Y-m-d H:i:s') . "\n");
        $write('-- Database: ' . DB_NAME . "\n");
        $write('-- Tables: ' . count($tables) . "\n\n");
        $write("SET NAMES utf8mb4;\n");
        $write("SET FOREIGN_KEY_CHECKS=0;\n\n");

        $rowCount = 0;
        foreach ($tables as $table) {
            $quoted = backup_quote_identifier($table);
            $write('-- Table: ' . preg_replace('/[\r\n]/', ' ', $table) . "\n");
            $write("DROP TABLE IF EXISTS $quoted;\n");

            $create = $db->query("SHOW CREATE TABLE $quoted")->fetch_row();
            $write(trim(preg_replace('/\s*\R\s*/', ' ', $create[1])) . ";\n");

            $data = $db->query("SELECT * FROM $quoted", MYSQLI_USE_RESULT);
            $binary = [];
            foreach ($data->fetch_fields() as $idx => $field) {
                $binary[$idx] = $field->charsetnr == 63 && in_array($field->type, [249, 250, 251, 252, 253, 254], true);
            }
            $prefix = "INSERT INTO $quoted VALUES ";
            $batch = [];
            $batchBytes = 0;
            while ($row = $data->fetch_row()) {
                $values = [];
                foreach ($row as $idx => $value) {
                    $values[] = backup_sql_value($value, $binary[$idx], $db);
                }
                $tuple = '(' . implode(',', $values) . ')';
                $batch[] = $tuple;
                $batchBytes += strlen($tuple);
                $rowCount++;
                if (count($batch) >= BACKUP_INSERT_BATCH_ROWS || $batchBytes >= BACKUP_INSERT_BATCH_BYTES) {
                    $write($prefix . implode(',', $batch) . ";\n");
                    $batch = [];
                    $batchBytes = 0;
                }
            }
            $data->free();
            if ($batch) {
                $write($prefix . implode(',', $batch) . ";\n");
            }
            $write("\n");
        }

        $write("SET FOREIGN_KEY_CHECKS=1;\n");
        $write(BACKUP_FOOTER . "\n");
        fclose($fh);
        $fh = null;
        if (!rename($tmp, $final)) {
            throw new RuntimeException('Could not finalize the backup file.');
        }
        if (function_exists('crypto_encrypt_file_in_place')) {
            crypto_encrypt_file_in_place($final, 'backup');
        }
        @chmod($final, 0640);
        $db->close();

        return ['ok' => true, 'file' => $name, 'size' => (int) filesize($final), 'tables' => count($tables), 'rows' => $rowCount];
    } catch (Throwable $e) {
        if (is_resource($fh)) {
            fclose($fh);
        }
        @unlink($tmp);
        error_log('backup_write failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Backup failed: ' . $e->getMessage()];
    }
}

function backup_create(string $label = 'manual'): array {
    return backup_with_lock(fn() => backup_write($label));
}

/** Yield SQL statements from a backup file (comments and blank lines skipped; decrypts transparently). */
function backup_read_statements(string $path): Generator {
    $isEncrypted = function_exists('crypto_is_encrypted_file') && crypto_is_encrypted_file($path);
    if ($isEncrypted) {
        $plaintext = crypto_decrypt_file_to_string($path, 'backup');
        if ($plaintext === null) {
            throw new RuntimeException('Cannot decrypt the backup file (invalid key or corrupted file).');
        }
        $fh = fopen('php://temp', 'w+b');
        if (!$fh) {
            throw new RuntimeException('Cannot allocate temporary stream for backup restore.');
        }
        fwrite($fh, $plaintext);
        rewind($fh);
    } else {
        $fh = fopen($path, 'rb');
        if (!$fh) {
            throw new RuntimeException('Cannot open the backup file.');
        }
    }
    try {
        $buffer = '';
        while (($line = fgets($fh)) !== false) {
            $trim = trim($line);
            if ($buffer === '') {
                if ($trim === '' || strpos($trim, '--') === 0 || strpos($trim, '#') === 0) {
                    continue;
                }
                if (strpos($trim, '/*') === 0 && preg_match('/\*\/;?$/', $trim)) {
                    continue; // executable comments (/*!...*/) are never run
                }
            }
            $buffer .= $line;
            if (strlen($buffer) > BACKUP_MAX_STATEMENT_BYTES) {
                throw new RuntimeException('A statement in the file is too large.');
            }
            if (substr(rtrim($line), -1) === ';') {
                yield rtrim($buffer);
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            throw new RuntimeException('The file ends in the middle of a statement.');
        }
    } finally {
        fclose($fh);
    }
}

/** @return string 'run' | 'skip' | 'deny' */
function backup_classify_statement(string $stmt): string {
    $s = ltrim($stmt);
    if (preg_match('/^INSERT INTO\s/i', $s)) {
        return 'run';
    }
    if (preg_match('/^DROP TABLE IF EXISTS\s+`[^`]+(?:``[^`]*)*`\s*;$/i', $s)) {
        return 'run';
    }
    if (preg_match('/^CREATE TABLE\s/i', $s)) {
        return preg_match('/\b(SELECT|INTO\s+(OUTFILE|DUMPFILE)|LOAD_FILE)\b/i', $s) ? 'deny' : 'run';
    }
    if (preg_match('/^SET\s+(FOREIGN_KEY_CHECKS|UNIQUE_CHECKS|NAMES|SQL_MODE|TIME_ZONE)\b[^;]*;$/i', $s)) {
        return 'run';
    }
    if (preg_match('/^(LOCK TABLES|UNLOCK TABLES)\b/i', $s)) {
        return 'skip';
    }
    return 'deny';
}

/** Check a file is a complete CAS backup and every statement is allowed. */
function backup_validate_file(string $path): array {
    $size = @filesize($path);
    if (!$size) {
        return ['ok' => false, 'error' => 'The file is empty.'];
    }
    $info = backup_file_info($path);
    if (!$info['is_backup']) {
        return ['ok' => false, 'error' => 'Not a backup created by this system (missing header).'];
    }
    if (!$info['complete']) {
        return ['ok' => false, 'error' => 'The backup is incomplete (it was cut off while being written).'];
    }
    $count = 0;
    try {
        foreach (backup_read_statements($path) as $stmt) {
            $kind = backup_classify_statement($stmt);
            if ($kind === 'deny') {
                return ['ok' => false, 'error' => 'The file contains a statement that is not allowed: ' . substr(preg_replace('/\s+/', ' ', $stmt), 0, 60) . '...'];
            }
            if ($kind === 'run') {
                $count++;
            }
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
    return ['ok' => true, 'statements' => $count];
}

/**
 * Restore the database from a backup file. A "pre-restore" backup of the current data is
 * taken first; maintenance mode is on while the restore runs.
 */
function backup_restore(string $path): array {
    return backup_with_lock(function () use ($path) {
        $check = backup_validate_file($path);
        if (!$check['ok']) {
            return $check;
        }

        $pre = backup_write('pre-restore');
        if (!$pre['ok']) {
            return ['ok' => false, 'error' => 'Restore cancelled: could not back up the current data first. ' . $pre['error']];
        }

        $flag = backup_root_path() . '/storage/maintenance.flag';
        $previousFlag = is_file($flag) ? (string) file_get_contents($flag) : '0';
        @file_put_contents($flag, '1');

        $executed = 0;
        try {
            $db = get_db_connection();
            $db->set_charset('utf8mb4');
            $db->query('SET FOREIGN_KEY_CHECKS=0');
            foreach (backup_read_statements($path) as $stmt) {
                if (backup_classify_statement($stmt) !== 'run') {
                    continue;
                }
                $db->query($stmt);
                $executed++;
            }
            $db->query('SET FOREIGN_KEY_CHECKS=1');
            $db->close();
            return ['ok' => true, 'statements' => $executed, 'pre_restore' => $pre['file']];
        } catch (Throwable $e) {
            error_log('backup_restore failed after ' . $executed . ' statements: ' . $e->getMessage());
            return [
                'ok' => false,
                'error' => 'Restore stopped after ' . $executed . ' statements: ' . $e->getMessage()
                    . ' Your data from before the restore is saved as ' . $pre['file'] . ' - restore that file to roll back.',
                'pre_restore' => $pre['file'],
            ];
        } finally {
            @file_put_contents($flag, trim($previousFlag) === '1' ? '1' : '0');
        }
    });
}

function backup_delete(string $name): bool {
    $path = backup_path($name);
    return $path !== null && @unlink($path);
}

/** Delete the oldest backups of a kind, keeping the newest $keep. @return int number deleted */
function backup_prune(string $kind, int $keep): int {
    $matching = array_values(array_filter(backup_list(), fn($b) => $b['kind'] === $kind));
    $deleted = 0;
    foreach (array_slice($matching, max(0, $keep)) as $old) {
        if (backup_delete($old['name'])) {
            $deleted++;
        }
    }
    return $deleted;
}

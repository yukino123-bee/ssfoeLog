<?php
/**
 * Data Retention & Automated Cleanup Helper
 *
 * Enforces configurable retention windows across audit logs, expired OTP codes,
 * expired trusted devices, old scheduled backups, and resolved application PII/documents.
 * Aggregate request records (type, status, dates) remain intact for reporting.
 */

function retention_root_path(): string {
    return defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
}

/** Return the active retention policy (configurable via .env). */
function retention_policy_config(): array {
    $envInt = function (string $key, int $default, int $min = 1): int {
        $raw = function_exists('app_env') ? app_env($key, (string) $default) : (string) $default;
        $val = (int) $raw;
        return $val >= $min ? $val : $default;
    };

    return [
        'audit_log_days' => $envInt('RETENTION_AUDIT_LOG_DAYS', 90, 7),
        'otp_days' => $envInt('RETENTION_OTP_DAYS', 7, 1),
        'trusted_device_days' => $envInt('RETENTION_TRUSTED_DEVICE_DAYS', 30, 1),
        'scheduled_backups_keep' => $envInt('RETENTION_BACKUP_KEEP', 14, 1),
        'resolved_request_days' => $envInt('RETENTION_RESOLVED_REQUEST_DAYS', 365, 30),
    ];
}

/**
 * Run all data retention cleanup tasks.
 *
 * @param bool $dryRun When true, counts what would be cleaned without deleting or modifying anything.
 * @param int|null $actorUserId Admin user ID if triggered from the UI, null for CLI/cron.
 * @return array{ok:bool,dry_run:bool,policy:array,counts:array<string,int>,errors:string[]}
 */
function retention_run(bool $dryRun = false, ?int $actorUserId = null): array {
    $policy = retention_policy_config();
    $counts = [
        'audit_logs_deleted' => 0,
        'otp_records_deleted' => 0,
        'expired_devices_deleted' => 0,
        'backups_pruned' => 0,
        'resolved_requests_purged' => 0,
        'document_files_deleted' => 0,
    ];
    $errors = [];

    $db = get_db_connection();

    // 1. Audit logs older than retention window
    try {
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $policy['audit_log_days'] . ' days'));
        if ($dryRun) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM audit_logs WHERE created_at < ?");
            if ($stmt) {
                $stmt->bind_param('s', $cutoff);
                $stmt->execute();
                $stmt->bind_result($cnt);
                $stmt->fetch();
                $counts['audit_logs_deleted'] = (int) $cnt;
                $stmt->close();
            }
        } else {
            $stmt = $db->prepare("DELETE FROM audit_logs WHERE created_at < ?");
            if ($stmt) {
                $stmt->bind_param('s', $cutoff);
                $stmt->execute();
                $counts['audit_logs_deleted'] = max(0, (int) $stmt->affected_rows);
                $stmt->close();
            }
        }
    } catch (Throwable $e) {
        $errors[] = 'audit_logs: ' . $e->getMessage();
    }

    // 2. Old / expired OTP verification records
    try {
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $policy['otp_days'] . ' days'));
        if ($dryRun) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM otp_verifications WHERE expires_at < ?");
            if ($stmt) {
                $stmt->bind_param('s', $cutoff);
                $stmt->execute();
                $stmt->bind_result($cnt);
                $stmt->fetch();
                $counts['otp_records_deleted'] = (int) $cnt;
                $stmt->close();
            }
        } else {
            $stmt = $db->prepare("DELETE FROM otp_verifications WHERE expires_at < ?");
            if ($stmt) {
                $stmt->bind_param('s', $cutoff);
                $stmt->execute();
                $counts['otp_records_deleted'] = max(0, (int) $stmt->affected_rows);
                $stmt->close();
            }
        }
    } catch (Throwable $e) {
        $errors[] = 'otp_verifications: ' . $e->getMessage();
    }

    // 3. Expired admin trusted devices
    try {
        if ($dryRun) {
            $res = $db->query("SELECT COUNT(*) AS c FROM admin_trusted_devices WHERE expires_at < NOW()");
            if ($res && ($row = $res->fetch_assoc())) {
                $counts['expired_devices_deleted'] = (int) $row['c'];
            }
        } else {
            if ($db->query("DELETE FROM admin_trusted_devices WHERE expires_at < NOW()")) {
                $counts['expired_devices_deleted'] = max(0, (int) $db->affected_rows);
            }
        }
    } catch (Throwable $e) {
        $errors[] = 'admin_trusted_devices: ' . $e->getMessage();
    }

    // 4. Prune old scheduled backups beyond retention count
    try {
        require_once retention_root_path() . '/app/helpers/backup.php';
        $scheduled = array_values(array_filter(backup_list(), fn($b) => $b['kind'] === 'scheduled'));
        $excess = max(0, count($scheduled) - $policy['scheduled_backups_keep']);
        if ($dryRun) {
            $counts['backups_pruned'] = $excess;
        } else {
            $counts['backups_pruned'] = backup_prune('scheduled', $policy['scheduled_backups_keep']);
        }
    } catch (Throwable $e) {
        $errors[] = 'backups: ' . $e->getMessage();
    }

    // 5. Purge uploaded documents & PII details for old completed/rejected applications
    //    (keeps anonymized aggregate row for historical statistics)
    try {
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $policy['resolved_request_days'] . ' days'));
        $stmt = $db->prepare(
            "SELECT id, reference_number, request_type, details
             FROM requests
             WHERE status IN ('completed', 'rejected')
               AND updated_at < ?
               AND details IS NOT NULL
               AND details <> ''
               AND details <> '{\"purged\":true}'"
        );
        if ($stmt) {
            $stmt->bind_param('s', $cutoff);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $root = retention_root_path();
            foreach ($rows as $row) {
                $rawDetails = function_exists('crypto_decrypt_string')
                    ? crypto_decrypt_string((string) ($row['details'] ?? ''), 'db-field')
                    : (string) ($row['details'] ?? '');
                $decoded = json_decode($rawDetails, true);
                if (is_array($decoded) && !empty($decoded['purged'])) {
                    continue;
                }

                $filesToDelete = [];
                if (is_array($decoded)) {
                    foreach ($decoded as $k => $v) {
                        if (is_string($k) && substr($k, -5) === '_path' && is_string($v) && $v !== '') {
                            $base = basename(str_replace('\\', '/', $v));
                            if (preg_match('/^[A-Za-z0-9._-]+$/', $base)) {
                                foreach ([$root . '/storage/uploads/requests/' . $base, $root . '/public/uploads/requests/' . $base] as $cand) {
                                    if (is_file($cand) && !is_link($cand)) {
                                        $filesToDelete[] = $cand;
                                    }
                                }
                            }
                        }
                    }
                }

                $ref = (string) ($row['reference_number'] ?? '');
                if (preg_match('/^(?:[A-F0-9]{10}|[A-F0-9]{16})$/', $ref)) {
                    $compiled = $root . '/storage/uploads/compiled/application_' . $ref . '.pdf';
                    if (is_file($compiled) && !is_link($compiled)) {
                        $filesToDelete[] = $compiled;
                    }
                }

                $counts['resolved_requests_purged']++;
                $counts['document_files_deleted'] += count($filesToDelete);

                if (!$dryRun) {
                    foreach ($filesToDelete as $filePath) {
                        @unlink($filePath);
                    }

                    // Clear PII from master row while retaining status/type/dates for reporting
                    $purgedJson = '{"purged":true}';
                    $upd = $db->prepare("UPDATE requests SET fullname = 'Purged (Retention Policy)', email = CONCAT('purged-', id, '@retention.local'), details = ? WHERE id = ?");
                    if ($upd) {
                        $rid = (int) $row['id'];
                        $upd->bind_param('si', $purgedJson, $rid);
                        $upd->execute();
                        $upd->close();
                    }

                    // Remove detail table row containing sensitive program-specific PII
                    $type = strtolower((string) ($row['request_type'] ?? ''));
                    if (in_array($type, ['educational', 'medical', 'burial', 'employment', 'transportation'], true)) {
                        $del = $db->prepare("DELETE FROM req_{$type} WHERE request_id = ?");
                        if ($del) {
                            $rid = (int) $row['id'];
                            $del->bind_param('i', $rid);
                            $del->execute();
                            $del->close();
                        }
                    }
                }
            }
        }
    } catch (Throwable $e) {
        $errors[] = 'resolved_requests: ' . $e->getMessage();
    }

    if (!$dryRun && function_exists('audit_event')) {
        audit_event($actorUserId, 'RETENTION_CLEANUP_RUN', $counts);
    }

    return [
        'ok' => empty($errors),
        'dry_run' => $dryRun,
        'policy' => $policy,
        'counts' => $counts,
        'errors' => $errors,
    ];
}

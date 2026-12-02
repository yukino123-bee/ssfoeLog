<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<?php
$qs = function (array $over) use ($tab, $from, $to) {
    return base_url('admin/security') . '?' . http_build_query(array_filter(array_merge(['tab' => $tab, 'from' => $from, 'to' => $to], $over), fn($v) => $v !== '' && $v !== null)) . '#activity';
};
$toneClass = [
    'ok'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'info'   => 'bg-slate-50 text-slate-700 border-slate-200',
    'change' => 'bg-amber-50 text-amber-800 border-amber-200',
    'data'   => 'bg-slate-100 text-slate-800 border-slate-300',
    'bad'    => 'bg-rose-50 text-rose-700 border-rose-200',
];
$formatDeviceLabel = static function (string $ua): string {
    $browser = 'Web Browser';
    if (stripos($ua, 'Edg/') !== false) {
        $browser = 'Microsoft Edge';
    } elseif (stripos($ua, 'Brave') !== false) {
        $browser = 'Brave Browser';
    } elseif (stripos($ua, 'Firefox/') !== false) {
        $browser = 'Mozilla Firefox';
    } elseif (stripos($ua, 'Chrome/') !== false) {
        $browser = 'Chromium / Chrome';
    } elseif (stripos($ua, 'Safari/') !== false) {
        $browser = 'Safari';
    }

    $os = '';
    if (stripos($ua, 'Windows') !== false) {
        $os = 'Windows';
    } elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) {
        $os = 'macOS';
    } elseif (stripos($ua, 'Android') !== false) {
        $os = 'Android';
    } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
        $os = 'iOS';
    } elseif (stripos($ua, 'Linux') !== false) {
        $os = 'Linux';
    }

    return $os !== '' ? ($browser . ' on ' . $os) : $browser;
};
?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Account Security</h1>
        <p class="text-[13px] text-slate-500 mt-1">Multi-factor authentication, encryption at rest, audit logging, and data retention controls.</p>
    </div>
    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 px-3 py-1.5 rounded-lg self-start sm:self-auto">
        <span class="h-2 w-2 rounded-full <?php echo $checkOn ? 'bg-emerald-600' : 'bg-amber-500'; ?>"></span>
        MFA <?php echo $checkOn ? 'active' : 'off'; ?>
    </span>
</div>

<?php if (!empty($_SESSION['success_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-900 border border-emerald-200 text-sm flex items-start gap-2.5">
        <i class="fas fa-check text-emerald-700 text-xs mt-1 shrink-0"></i>
        <span class="break-words min-w-0"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
    </div>
<?php endif; ?>
<?php if (!empty($_SESSION['error_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-rose-50 text-rose-900 border border-rose-200 text-sm flex items-start gap-2.5">
        <i class="fas fa-exclamation-circle text-rose-700 text-xs mt-1 shrink-0"></i>
        <span class="break-words min-w-0"><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
    </div>
<?php endif; ?>

<!-- Unified Security Controls Strip -->
<section aria-label="Security controls" class="mb-6 bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
        <div class="p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-slate-500">Multi-Factor Authentication (MFA)</span>
                <span class="h-2 w-2 rounded-full <?php echo $checkOn ? 'bg-emerald-600' : 'bg-amber-500'; ?>"></span>
            </div>
            <div class="mt-2 text-lg font-bold text-slate-900 tracking-tight">
                <?php echo $checkOn ? 'Active (6-digit email OTP)' : 'Disabled'; ?>
            </div>
            <div class="mt-1.5 text-xs text-slate-500 truncate" title="<?php echo htmlspecialchars((string) $user['email']); ?>">
                Verification codes sent to <?php echo htmlspecialchars((string) $user['email']); ?>
            </div>
        </div>

        <div class="p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-slate-500">Data Encryption at Rest</span>
                <span class="h-2 w-2 rounded-full <?php echo !empty($encryptionOn) ? 'bg-emerald-600' : 'bg-amber-500'; ?>"></span>
            </div>
            <div class="mt-2 text-lg font-bold text-slate-900 tracking-tight">
                <?php echo !empty($encryptionOn) ? 'AES-256-GCM' : 'Disabled'; ?>
            </div>
            <div class="mt-1.5 text-xs text-slate-500">
                Protects applications, uploaded files, PDFs &amp; backups
            </div>
        </div>

        <div class="p-5">
            <div class="text-xs font-medium text-slate-500">Last Verified Sign-In</div>
            <div class="mt-2 text-lg font-bold text-slate-900 tracking-tight tabular-nums">
                <?php echo $lastLoginAt ? htmlspecialchars(date('M j, Y g:i A', strtotime($lastLoginAt))) : 'Not recorded'; ?>
            </div>
            <div class="mt-1.5 text-xs text-slate-500 tabular-nums">
                <?php echo $lastLoginIp ? 'IP ' . htmlspecialchars($lastLoginIp) : 'Network address not logged'; ?>
            </div>
        </div>
    </div>
</section>

<!-- Audit Log -->
<section id="activity" class="bg-white border border-slate-200 rounded-lg overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Audit log</h2>
            <p class="text-xs text-slate-500 mt-0.5">Read-only record of sign-ins, record updates, approvals, and data exports.</p>
        </div>
        <span class="text-xs text-slate-400 tabular-nums shrink-0"><?php echo number_format((int) $logTotal); ?> entries</span>
    </div>

    <!-- Filter Toolbar -->
    <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col xl:flex-row xl:items-end justify-between gap-4">
        <div class="flex flex-wrap gap-1.5">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?php echo htmlspecialchars($qs(['tab' => $key, 'page' => null]), ENT_QUOTES); ?>"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors <?php echo $tab === $key ? 'bg-[#b91c1c] text-white border-[#b91c1c]' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'; ?>">
                    <?php echo htmlspecialchars($label); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="<?php echo base_url('admin/security'); ?>" class="flex flex-wrap items-end gap-2.5">
            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
            <div>
                <label for="log-from" class="block text-xs font-semibold text-slate-700 mb-1">From</label>
                <input type="date" id="log-from" name="from" value="<?php echo htmlspecialchars($from); ?>"
                       class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 tabular-nums focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none">
            </div>
            <div>
                <label for="log-to" class="block text-xs font-semibold text-slate-700 mb-1">To</label>
                <input type="date" id="log-to" name="to" value="<?php echo htmlspecialchars($to); ?>"
                       class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 tabular-nums focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none">
            </div>
            <button type="submit"
                    class="rounded-lg bg-[#b91c1c] hover:bg-[#991b1b] text-white text-xs font-semibold px-3.5 py-2 transition-colors">
                Filter
            </button>
            <?php if ($from !== '' || $to !== ''): ?>
                <a href="<?php echo htmlspecialchars($qs(['from' => null, 'to' => null, 'page' => null]), ENT_QUOTES); ?>"
                   class="text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline py-2 px-1">
                    Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($logRows)): ?>
        <div class="py-10 px-5">
            <p class="text-sm font-semibold text-slate-800">No audit entries for this filter</p>
            <p class="text-xs text-slate-500 mt-1">Try switching the category tab or clearing the date range.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" style="min-width:680px">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500">
                        <th class="py-2.5 px-5">Timestamp</th>
                        <th class="py-2.5 px-5">User</th>
                        <th class="py-2.5 px-5">Event</th>
                        <th class="py-2.5 px-5">Details</th>
                        <th class="py-2.5 px-5">IP address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php foreach ($logRows as $row):
                        $info = $catalog[$row['action']] ?? ['other', $row['action'], 'info'];
                        $who = $row['fullname'] ?: ($row['user_id'] ? 'Removed account' : 'Visitor / applicant');
                    ?>
                        <tr class="align-top hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-5 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($row['created_at']))); ?>
                            </td>
                            <td class="py-3 px-5 font-medium text-slate-900 whitespace-nowrap">
                                <?php echo htmlspecialchars($who); ?>
                            </td>
                            <td class="py-3 px-5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded border text-xs font-medium <?php echo $toneClass[$info[2]] ?? $toneClass['info']; ?>">
                                    <?php echo htmlspecialchars($info[1]); ?>
                                </span>
                            </td>
                            <td class="py-3 px-5 text-xs text-slate-600 break-words leading-relaxed">
                                <?php echo htmlspecialchars(audit_details_text($row['action'], $row['details'], $row['resource_id'])); ?>
                            </td>
                            <td class="py-3 px-5 text-xs text-slate-500 tabular-nums whitespace-nowrap">
                                <?php echo htmlspecialchars((string) $row['ip_address']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4 text-xs text-slate-500 tabular-nums">
            <span><?php echo number_format((int) $logTotal); ?> entries &middot; Page <?php echo (int) $page; ?> of <?php echo (int) $totalPages; ?></span>
            <div class="flex items-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="<?php echo htmlspecialchars($qs(['page' => $page - 1]), ENT_QUOTES); ?>"
                       class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        Newer
                    </a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?php echo htmlspecialchars($qs(['page' => $page + 1]), ENT_QUOTES); ?>"
                       class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        Older
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Session Control & Data Retention -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

    <!-- Trusted Browsers (Session Control) -->
    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Trusted browsers</h2>
                <p class="text-xs text-slate-500 mt-0.5">Verified devices allowed to skip email OTP for 30 days.</p>
            </div>
            <span class="text-xs text-slate-400 tabular-nums shrink-0"><?php echo count($devices); ?> active</span>
        </div>

        <?php if (empty($devices)): ?>
            <div class="p-5">
                <p class="text-xs text-slate-500">No trusted browsers saved. Every sign-in will require a 6-digit email verification code.</p>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-slate-100 text-sm">
                <?php foreach ($devices as $d): ?>
                    <li class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-xs">
                                <?php echo htmlspecialchars($formatDeviceLabel((string) $d['label'])); ?>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5 tabular-nums">
                                Added <?php echo htmlspecialchars(date('M j, Y', strtotime($d['created_at']))); ?> &middot; expires <?php echo htmlspecialchars(date('M j, Y', strtotime($d['expires_at']))); ?>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 shrink-0">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                            Trusted
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="POST" action="<?php echo base_url('admin/security'); ?>"
                  class="p-5 border-t border-slate-200 bg-slate-50/50 space-y-3"
                  data-confirm="Revoke all trusted browsers? You will be asked for a 6-digit email code on your next sign-in."
                  data-confirm-title="Revoke trusted browsers?"
                  data-confirm-button="Yes, revoke all"
                  data-confirm-tone="danger">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
                <input type="hidden" name="security_action" value="forget_devices">
                <div>
                    <label for="forget-devices-password" class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm with your password</label>
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <input type="password" id="forget-devices-password" name="current_password" required autocomplete="current-password" placeholder="Enter password"
                               class="w-full sm:flex-1 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none">
                        <button type="submit"
                                class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-4 py-2 transition-colors shrink-0">
                            Revoke all browsers
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <!-- Data Retention Policy -->
    <?php if (!empty($retentionPolicy)): ?>
    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Data retention policy</h2>
            <p class="text-xs text-slate-500 mt-0.5">Scheduled disposal windows for logs, OTPs, backups, and resolved records.</p>
        </div>

        <dl class="divide-y divide-slate-100 text-xs">
            <div class="px-5 py-3 flex items-center justify-between gap-4">
                <dt class="text-slate-600">Audit logs retained</dt>
                <dd class="font-semibold text-slate-900 tabular-nums shrink-0"><?php echo (int) $retentionPolicy['audit_log_days']; ?> days</dd>
            </div>
            <div class="px-5 py-3 flex items-center justify-between gap-4">
                <dt class="text-slate-600">OTP verification records</dt>
                <dd class="font-semibold text-slate-900 tabular-nums shrink-0"><?php echo (int) $retentionPolicy['otp_days']; ?> days</dd>
            </div>
            <div class="px-5 py-3 flex items-center justify-between gap-4">
                <dt class="text-slate-600">Trusted browser sessions</dt>
                <dd class="font-semibold text-slate-900 tabular-nums shrink-0"><?php echo (int) $retentionPolicy['trusted_device_days']; ?> days</dd>
            </div>
            <div class="px-5 py-3 flex items-center justify-between gap-4">
                <dt class="text-slate-600">Scheduled backups kept</dt>
                <dd class="font-semibold text-slate-900 tabular-nums shrink-0">Newest <?php echo (int) $retentionPolicy['scheduled_backups_keep']; ?></dd>
            </div>
            <div class="px-5 py-3 flex items-center justify-between gap-4">
                <dt class="text-slate-600">Resolved application PII &amp; files purged after <span class="text-slate-400">(counts kept)</span></dt>
                <dd class="font-semibold text-slate-900 tabular-nums shrink-0"><?php echo (int) $retentionPolicy['resolved_request_days']; ?> days</dd>
            </div>
        </dl>

        <form method="POST" action="<?php echo base_url('admin/security'); ?>"
              class="p-5 border-t border-slate-200 bg-slate-50/50 space-y-3"
              data-confirm="Run data retention cleanup now? Expired logs, OTPs, old scheduled backups, and documents past the retention window will be removed."
              data-confirm-title="Run retention cleanup?"
              data-confirm-button="Yes, run cleanup"
              data-confirm-tone="danger">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
            <input type="hidden" name="security_action" value="run_retention">
            <div>
                <label for="retention-password" class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm with your password</label>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input type="password" id="retention-password" name="current_password" required autocomplete="current-password" placeholder="Enter password"
                           class="w-full sm:flex-1 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none">
                    <button type="submit"
                            class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-4 py-2 transition-colors shrink-0">
                        Run cleanup now
                    </button>
                </div>
            </div>
        </form>
    </section>
    <?php endif; ?>
</div>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

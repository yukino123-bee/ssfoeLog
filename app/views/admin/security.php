<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<div class="max-w-3xl">
    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 tracking-tight">Account Security</h1>
    <p class="mt-1 text-gray-500 text-sm mb-8">When you sign in from a computer or phone the system does not know, a 6-digit code is emailed to you first. Even if someone learns your password, they cannot get in without your email.</p>

    <?php if (!empty($_SESSION['success_message'])): ?>
        <div class="mb-6 p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm font-medium flex items-start gap-3">
            <i class="fas fa-check-circle text-emerald-600 mt-0.5"></i>
            <span class="break-words min-w-0"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error_message'])): ?>
        <div class="mb-6 p-4 rounded-xl border border-rose-200 bg-rose-50 text-rose-800 text-sm font-medium flex items-start gap-3">
            <i class="fas fa-exclamation-circle text-rose-600 mt-0.5"></i>
            <span class="break-words min-w-0"><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
        </div>
    <?php endif; ?>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm mb-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl <?php echo $checkOn ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'; ?> flex items-center justify-center text-xl flex-shrink-0"><i class="fas fa-shield-alt"></i></div>
            <div>
                <h2 class="text-base font-semibold text-gray-900">New-device check is <?php echo $checkOn ? 'on' : 'off'; ?></h2>
                <p class="text-sm text-gray-500">Codes are sent to <?php echo htmlspecialchars((string) $user['email']); ?>.</p>
            </div>
        </div>
        <?php if ($lastLoginAt): ?>
            <p class="mt-4 text-xs text-gray-400">Your last sign-in: <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($lastLoginAt))); ?><?php echo $lastLoginIp ? ' from ' . htmlspecialchars($lastLoginIp) : ''; ?></p>
        <?php endif; ?>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm mb-6">
        <h2 class="text-base font-semibold text-gray-900">Browsers you have remembered</h2>
        <p class="text-sm text-gray-500 mb-3">On these browsers you only need your password, for 30 days.</p>
        <?php if (empty($devices)): ?>
            <p class="text-sm text-gray-400">None.</p>
        <?php else: ?>
            <ul class="divide-y divide-gray-100 text-sm">
                <?php foreach ($devices as $d): ?>
                    <li class="py-2">
                        <div class="text-gray-800 break-words"><?php echo htmlspecialchars((string) $d['label']); ?></div>
                        <div class="text-xs text-gray-400">Added <?php echo htmlspecialchars(date('M j, Y', strtotime($d['created_at']))); ?> · valid until <?php echo htmlspecialchars(date('M j, Y', strtotime($d['expires_at']))); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="POST" action="<?php echo base_url('admin/security'); ?>" class="mt-4" data-confirm="Remove all remembered browsers? You will get an emailed code the next time you sign in.">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
                <input type="password" name="current_password" required autocomplete="current-password" placeholder="Your password"
                       class="w-full sm:w-72 px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none">
                <button type="submit" class="mt-3 sm:mt-0 sm:ml-3 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold px-4 py-2.5 hover:bg-gray-50">Remove all remembered browsers</button>
            </form>
        <?php endif; ?>
    </div>

    <?php
    $qs = function (array $over) use ($tab, $from, $to) {
        return base_url('admin/security') . '?' . http_build_query(array_filter(array_merge(['tab' => $tab, 'from' => $from, 'to' => $to], $over), fn($v) => $v !== '' && $v !== null)) . '#activity';
    };
    $toneClass = ['ok' => 'bg-emerald-50 text-emerald-700', 'info' => 'bg-blue-50 text-blue-700', 'change' => 'bg-amber-50 text-amber-800', 'data' => 'bg-purple-50 text-purple-700', 'bad' => 'bg-rose-50 text-rose-700'];
    ?>
    <div id="activity" class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm mb-6">
        <h2 class="text-base font-semibold text-gray-900">Activity log</h2>
        <p class="text-sm text-gray-500 mb-4">Who did what and when: sign-ins, changes, and data going in or out of the system. Entries cannot be edited here.</p>

        <div class="flex flex-wrap gap-2 mb-4">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?php echo htmlspecialchars($qs(['tab' => $key, 'page' => null]), ENT_QUOTES); ?>"
                   class="px-3 py-1.5 rounded-full text-xs font-semibold border <?php echo $tab === $key ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'; ?>"><?php echo htmlspecialchars($label); ?></a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="<?php echo base_url('admin/security'); ?>" class="flex flex-wrap items-end gap-3 mb-4">
            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
            <label class="text-xs text-gray-500">From<br><input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>" class="mt-1 px-3 py-2 rounded-lg border border-gray-300 text-sm"></label>
            <label class="text-xs text-gray-500">To<br><input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>" class="mt-1 px-3 py-2 rounded-lg border border-gray-300 text-sm"></label>
            <button type="submit" class="rounded-lg bg-gray-800 text-white text-sm font-semibold px-4 py-2">Show</button>
            <?php if ($from !== '' || $to !== ''): ?>
                <a href="<?php echo htmlspecialchars($qs(['from' => null, 'to' => null, 'page' => null]), ENT_QUOTES); ?>" class="text-xs text-gray-500 underline py-2">Clear dates</a>
            <?php endif; ?>
        </form>

        <?php if (empty($logRows)): ?>
            <p class="text-sm text-gray-400 py-6 text-center">Nothing recorded for this selection.</p>
        <?php else: ?>
            <div class="overflow-x-auto -mx-2">
                <table class="min-w-full text-sm" style="min-width:640px">
                    <thead>
                        <tr class="text-left text-[11px] uppercase tracking-wider text-gray-400">
                            <th class="px-2 py-2 font-semibold">When</th>
                            <th class="px-2 py-2 font-semibold">Who</th>
                            <th class="px-2 py-2 font-semibold">What happened</th>
                            <th class="px-2 py-2 font-semibold">Details</th>
                            <th class="px-2 py-2 font-semibold">Network address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($logRows as $row):
                            $info = $catalog[$row['action']] ?? ['other', $row['action'], 'info'];
                            $who = $row['fullname'] ?: ($row['user_id'] ? 'Removed account' : 'Visitor / applicant');
                        ?>
                            <tr class="align-top">
                                <td class="px-2 py-2.5 whitespace-nowrap text-gray-600"><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($row['created_at']))); ?></td>
                                <td class="px-2 py-2.5 text-gray-800"><?php echo htmlspecialchars($who); ?></td>
                                <td class="px-2 py-2.5"><span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold <?php echo $toneClass[$info[2]] ?? $toneClass['info']; ?>"><?php echo htmlspecialchars($info[1]); ?></span></td>
                                <td class="px-2 py-2.5 text-gray-600 break-words"><?php echo htmlspecialchars(audit_details_text($row['action'], $row['details'], $row['resource_id'])); ?></td>
                                <td class="px-2 py-2.5 text-gray-400 whitespace-nowrap"><?php echo htmlspecialchars((string) $row['ip_address']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex items-center justify-between text-xs text-gray-500">
                <span><?php echo (int) $logTotal; ?> entries · page <?php echo (int) $page; ?> of <?php echo (int) $totalPages; ?></span>
                <span class="flex gap-3">
                    <?php if ($page > 1): ?><a class="underline" href="<?php echo htmlspecialchars($qs(['page' => $page - 1]), ENT_QUOTES); ?>">Newer</a><?php endif; ?>
                    <?php if ($page < $totalPages): ?><a class="underline" href="<?php echo htmlspecialchars($qs(['page' => $page + 1]), ENT_QUOTES); ?>">Older</a><?php endif; ?>
                </span>
            </div>
        <?php endif; ?>
    </div>

    <details class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm text-sm text-gray-600">
        <summary class="cursor-pointer font-semibold text-gray-700">For your IT support person</summary>
        <ul class="mt-3 list-disc pl-5 space-y-1">
            <li>Settings in <code>.env</code>: <code>ADMIN_DEVICE_CHECK</code> (true/false; use false only if email sending is broken), <code>ADMIN_IDLE_MINUTES</code> (default 30), <code>ADMIN_SESSION_HOURS</code> (default 8).</li>
            <li>The code email uses the normal mail settings (<code>MAIL_*</code>). A code works for 10 minutes, with at most 5 tries, and 5 emails per hour per admin.</li>
        </ul>
    </details>
</div>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

<?php
$displayRole = (($admin['role'] ?? '') === 'admin') ? 'SSFO Facilitator' : ucfirst((string)($admin['role'] ?? 'Facilitator'));
$displayPosition = trim((string)($adminInfo['position'] ?? ''));
if ($displayPosition === '' || strcasecmp($displayPosition, 'System Administrator') === 0) {
    $displayPosition = 'Support Services Facilitator';
}
$displayDepartment = trim((string)($adminInfo['department'] ?? ''));
$avatarChars = strtoupper(mb_substr($admin['fullname'] ?? 'F', 0, 1));
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Facilitator Profile</h1>
        <p class="text-[13px] text-slate-500 mt-1">
            Manage your facilitator details, office assignment, and account password.
        </p>
    </div>
    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 px-3 py-1.5 rounded-lg self-start sm:self-auto">
        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
        <?php echo htmlspecialchars($displayRole); ?>
    </span>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-2.5 text-sm">
        <i class="fas fa-check-circle mt-0.5 text-emerald-600 shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 flex items-start gap-2.5 text-sm">
        <i class="fas fa-exclamation-circle mt-0.5 text-rose-600 shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['error_message']); ?></span>
    </div>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Left Column: Facilitator Identity Summary -->
    <aside class="lg:col-span-4 space-y-6">
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="h-2 bg-[#b91c1c]"></div>
            <div class="p-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-rose-50 text-[#b91c1c] border border-rose-200/80 flex items-center justify-center font-bold text-xl shrink-0">
                        <?php echo htmlspecialchars($avatarChars); ?>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-slate-900 leading-tight truncate">
                            <?php echo htmlspecialchars($admin['fullname'] ?? ''); ?>
                        </h2>
                        <p class="text-xs font-semibold text-[#b91c1c] mt-0.5 truncate">
                            <?php echo htmlspecialchars($displayPosition); ?>
                        </p>
                    </div>
                </div>

                <dl class="mt-6 pt-5 border-t border-slate-100 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-xs text-slate-500">Email</dt>
                        <dd class="text-xs font-medium text-slate-800 truncate"><?php echo htmlspecialchars($admin['email'] ?? ''); ?></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-xs text-slate-500">Phone</dt>
                        <dd class="text-xs font-medium text-slate-800 tabular-nums">
                            <?php
                            $phoneVal = trim((string)($adminInfo['phone'] ?? $admin['phone'] ?? ''));
                            echo $phoneVal !== '' ? htmlspecialchars($phoneVal) : '<span class="text-slate-400">Not set</span>';
                            ?>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-xs text-slate-500">Office</dt>
                        <dd class="text-xs font-medium text-slate-800 truncate">
                            <?php echo $displayDepartment !== '' ? htmlspecialchars($displayDepartment) : 'SSFO'; ?>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Account Overview -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Account details</h3>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Role</span>
                    <span class="font-semibold text-slate-900"><?php echo htmlspecialchars($displayRole); ?></span>
                </div>
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Member since</span>
                    <span class="font-semibold text-slate-900 tabular-nums">
                        <?php echo date('M d, Y', strtotime($admin['created_at'] ?? 'now')); ?>
                    </span>
                </div>
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Security</span>
                    <a href="<?php echo base_url('admin/security'); ?>" class="font-semibold text-[#b91c1c] hover:text-[#7f1d1d] hover:underline">
                        Account security
                    </a>
                </div>
            </div>
        </div>
    </aside>

    <!-- Right Column: Edit Facilitator Profile Form -->
    <div class="lg:col-span-8">
        <form action="<?php echo base_url('admin/profile/update'); ?>" method="POST"
              class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

            <!-- Facilitator Information -->
            <div class="p-6 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Facilitator information</h3>
                <p class="text-xs text-slate-500 mt-0.5">Name and contact details shown across the console and official records.</p>

                <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="fullname" class="block text-xs font-semibold text-slate-700 mb-1.5">Full name</label>
                        <input type="text" id="fullname" name="fullname"
                               value="<?php echo htmlspecialchars($admin['fullname'] ?? ''); ?>" required
                               placeholder="e.g. Lanny M. Cagatin"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email address</label>
                        <input type="email" id="email" name="email"
                               value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>" required
                               placeholder="facilitator@ssfo.gov.ph"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>

                    <div class="md:col-span-2">
                        <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Contact number</label>
                        <input type="text" id="phone" name="phone"
                               value="<?php echo htmlspecialchars($adminInfo['phone'] ?? $admin['phone'] ?? ''); ?>"
                               placeholder="09XX XXX XXXX"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>
                </div>
            </div>

            <!-- Office Assignment -->
            <div class="p-6 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Office assignment</h3>
                <p class="text-xs text-slate-500 mt-0.5">Your office unit and facilitator designation within SSFO.</p>

                <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="department" class="block text-xs font-semibold text-slate-700 mb-1.5">Office / Unit</label>
                        <input type="text" id="department" name="department"
                               value="<?php echo htmlspecialchars($adminInfo['department'] ?? ''); ?>"
                               placeholder="Support Services Facilitator's Office"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>

                    <div>
                        <label for="position" class="block text-xs font-semibold text-slate-700 mb-1.5">Designation</label>
                        <input type="text" id="position" name="position"
                               value="<?php echo htmlspecialchars($adminInfo['position'] ?? ''); ?>"
                               placeholder="Support Services Facilitator"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>

                    <div class="md:col-span-2">
                        <label for="bio" class="block text-xs font-semibold text-slate-700 mb-1.5">Office notes / Bio</label>
                        <textarea id="bio" name="bio" rows="3"
                                  placeholder="Optional notes about your role or assigned assistance programs"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all resize-none"><?php echo htmlspecialchars($adminInfo['bio'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Password & Sign-in Security -->
            <div class="p-6 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Sign-in security</h3>
                <p class="text-xs text-slate-500 mt-0.5">Enter your current password when changing your email address or setting a new password.</p>

                <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Current password</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                               placeholder="Required for email or password change"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">New password</label>
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               placeholder="Leave blank to keep current password"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>
                </div>
            </div>

            <!-- Form Footer -->
            <div class="px-6 py-4 bg-slate-50 flex items-center justify-between gap-4">
                <p class="text-xs text-slate-500">Changes take effect immediately after saving.</p>
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white px-5 py-2.5 rounded-lg text-xs font-semibold transition-colors">
                    <i class="fas fa-save text-[11px]"></i>
                    <span>Save changes</span>
                </button>
            </div>
        </form>
    </div>

</div>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

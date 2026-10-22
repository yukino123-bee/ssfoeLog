<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<?php
// Plain-language descriptions of where each backup came from.
$kindLabels = [
    'manual' => ['Saved by you', 'bg-gray-100 text-gray-700 ring-gray-200'],
    'scheduled' => ['Saved automatically', 'bg-blue-50 text-blue-700 ring-blue-200'],
    'pre-restore' => ['Safety copy made before a restore', 'bg-amber-50 text-amber-800 ring-amber-200'],
    'uploaded' => ['Added from a file', 'bg-purple-50 text-purple-700 ring-purple-200'],
];

$usableBackups = array_values(array_filter($backups, fn($b) => $b['complete']));
$lastBackup = $usableBackups[0] ?? null;
$daysSince = $lastBackup ? (int) floor((time() - $lastBackup['mtime']) / 86400) : null;

function backup_friendly_ago(int $timestamp): string {
    $days = (int) floor((time() - $timestamp) / 86400);
    if ($days <= 0) {
        $hours = (int) floor((time() - $timestamp) / 3600);
        return $hours <= 0 ? 'just now' : $hours . ($hours === 1 ? ' hour ago' : ' hours ago');
    }
    return $days === 1 ? 'yesterday' : $days . ' days ago';
}
?>

<div class="max-w-4xl">
    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 tracking-tight">Backup &amp; Restore</h1>
    <p class="mt-1 text-gray-500 text-sm mb-8">Keep a safe copy of all your information (applications, programs, announcements and messages) and bring it back if something goes wrong.</p>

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

    <!-- Back up now -->
    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="flex items-center gap-4 min-w-0">
                <?php
                    $stale = $lastBackup === null || $daysSince >= 7;
                ?>
                <div class="w-12 h-12 rounded-xl <?php echo $stale ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'; ?> flex items-center justify-center text-xl flex-shrink-0">
                    <i class="fas <?php echo $stale ? 'fa-exclamation-triangle' : 'fa-shield-alt'; ?>"></i>
                </div>
                <div class="min-w-0">
                    <?php if ($lastBackup === null): ?>
                        <h2 class="text-base font-semibold text-gray-900">You have no backup yet</h2>
                        <p class="text-sm text-gray-500">Make one now so your information is safe.</p>
                    <?php else: ?>
                        <h2 class="text-base font-semibold text-gray-900">Last backup: <?php echo backup_friendly_ago($lastBackup['mtime']); ?></h2>
                        <p class="text-sm text-gray-500">
                            <?php echo date('F j, Y \a\t g:i A', $lastBackup['mtime']); ?>
                            <?php if ($stale): ?> &middot; <span class="text-amber-700 font-semibold">It is a good idea to back up again.</span><?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            <form method="POST" action="<?php echo base_url('admin/backups/create'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <button type="submit" class="w-full sm:w-auto rounded-xl bg-gradient-to-r from-rose-600 to-red-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 hover:from-rose-500 hover:to-red-500 transition-all">
                    <i class="fas fa-save mr-2"></i>Back up now
                </button>
            </form>
        </div>
    </div>

    <!-- Saved backups -->
    <div class="rounded-2xl border border-gray-100 bg-white shadow-sm mb-6 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-base font-semibold text-gray-900">Your saved backups</h2>
            <p class="text-xs text-gray-500 mt-0.5">The newest backup is at the top. Choose &ldquo;Restore&rdquo; to go back to how things were on that date.</p>
        </div>

        <?php if (empty($backups)): ?>
            <div class="py-14 text-center">
                <div class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-gray-50 text-gray-300 mb-3"><i class="fas fa-box-open text-xl"></i></div>
                <p class="text-sm font-semibold text-gray-500">Nothing saved yet</p>
                <p class="text-xs text-gray-400 mt-1">Press &ldquo;Back up now&rdquo; above to make your first backup.</p>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-gray-50">
                <?php foreach ($backups as $b):
                    $usable = $b['complete'];
                    [$kindText, $kindClass] = $kindLabels[$b['kind']] ?? $kindLabels['manual'];
                    $when = date('F j, Y \a\t g:i A', $b['mtime']);
                ?>
                <li class="px-6 py-4 flex flex-col lg:flex-row lg:items-center gap-3 lg:gap-6">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-gray-900">Backup of <?php echo $when; ?></p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-gray-500">
                            <span class="<?php echo $kindClass; ?> px-2 py-0.5 rounded-full text-[10px] font-bold ring-1 ring-inset"><?php echo $kindText; ?></span>
                            <?php if ($usable): ?>
                                <span class="bg-emerald-50 text-emerald-700 ring-emerald-200 px-2 py-0.5 rounded-full text-[10px] font-bold ring-1 ring-inset"><i class="fas fa-check mr-1"></i>Ready to use</span>
                                <span>Size: <?php echo backup_format_bytes($b['size']); ?></span>
                            <?php else: ?>
                                <span class="bg-rose-50 text-rose-700 ring-rose-200 px-2 py-0.5 rounded-full text-[10px] font-bold ring-1 ring-inset"><i class="fas fa-times mr-1"></i>Damaged &ndash; cannot be used</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($usable): ?>
                        <a href="<?php echo escape_output(base_url('admin/backups/download?file=' . rawurlencode($b['name'])), 'attr'); ?>"
                           class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 transition-colors">
                            <i class="fas fa-download"></i> Save to my computer
                        </a>
                        <button type="button" data-restore="<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>" data-when="<?php echo htmlspecialchars($when, ENT_QUOTES); ?>"
                                class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-100 transition-colors">
                            <i class="fas fa-undo"></i> Restore
                        </button>
                        <?php endif; ?>
                        <form method="POST" action="<?php echo base_url('admin/backups/delete'); ?>" class="inline"
                              data-confirm="You will no longer be able to restore from it. This cannot be undone." data-confirm-title="Delete this backup?" data-confirm-button="Yes, delete backup" data-confirm-tone="danger">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="file" value="<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>">
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <!-- Add a backup file -->
    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm mb-6">
        <h2 class="text-base font-semibold text-gray-900 mb-1 flex items-center gap-2"><i class="fas fa-upload text-gray-500"></i> Add a backup from your computer</h2>
        <p class="text-sm text-gray-500 mb-4">Moving to a new computer or lost your saved backups? Choose the backup file you saved earlier. Adding a file does not change your current information &ndash; you still have to press &ldquo;Restore&rdquo; to use it.</p>
        <form method="POST" action="<?php echo base_url('admin/backups/upload'); ?>" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="file" name="backup_file" accept=".sql" required
                   class="block w-full sm:flex-1 text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-900 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-gray-800">
            <button type="submit" class="rounded-xl bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800 transition-colors">Add backup</button>
        </form>
    </div>

    <!-- Hidden technical note for whoever supports the system -->
    <details class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm text-sm text-gray-500">
        <summary class="cursor-pointer font-semibold text-gray-600">For your IT support person</summary>
        <p class="mt-3">To make backups happen automatically every day, schedule this command (cron / Task Scheduler). It keeps the newest 14:</p>
        <code class="block mt-2 rounded-lg bg-gray-900 text-gray-100 text-xs p-3 break-all select-all">0 2 * * * php <?php echo htmlspecialchars(ROOT_PATH); ?>/scripts/backup_database.php --keep=14</code>
        <p class="mt-3">Backups cover the database only. Photos and documents that applicants uploaded are stored separately and should be copied as well.</p>
    </details>
</div>

<!-- Restore confirmation -->
<div id="restore-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="restore-title">
    <div id="restore-overlay" class="absolute inset-0 bg-slate-950/70 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-start gap-4 mb-4">
            <div class="w-11 h-11 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="min-w-0">
                <h3 id="restore-title" class="text-lg font-bold text-gray-900">Go back to this backup?</h3>
                <p class="text-sm text-gray-500 mt-1">Backup of <span id="restore-when" class="font-semibold text-gray-700"></span></p>
            </div>
        </div>
        <ul class="text-sm text-gray-600 space-y-2 mb-5 list-disc pl-5">
            <li>Everything in the system will go back to <strong>how it was on that date</strong>.</li>
            <li>Anything added or changed <strong>after</strong> that date will be lost, including new applications.</li>
            <li>We first save a safety copy of what you have now, so you can undo this if needed.</li>
            <li>The public website shows a &ldquo;maintenance&rdquo; message for a short moment while this happens.</li>
        </ul>
        <form method="POST" action="<?php echo base_url('admin/backups/restore'); ?>" id="restore-form">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="file" id="restore-file-input" value="">
            <label for="restore-confirm" class="block text-sm font-semibold text-gray-700 mb-2">To confirm, type the word <span class="font-black tracking-widest">RESTORE</span> below</label>
            <input type="text" id="restore-confirm" name="confirm" autocomplete="off" placeholder="Type RESTORE here"
                   class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm font-bold tracking-widest focus:border-rose-500 focus:bg-white outline-none">
            <div class="mt-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <button type="button" id="restore-cancel" class="rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">No, keep things as they are</button>
                <button type="submit" id="restore-submit" disabled class="rounded-xl bg-gradient-to-r from-rose-600 to-red-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-40 disabled:cursor-not-allowed">Yes, restore</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('restore-modal');
    var confirmInput = document.getElementById('restore-confirm');
    var submitBtn = document.getElementById('restore-submit');
    var form = document.getElementById('restore-form');

    function openModal(name, when) {
        document.getElementById('restore-when').textContent = when;
        document.getElementById('restore-file-input').value = name;
        confirmInput.value = '';
        submitBtn.disabled = true;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        confirmInput.focus();
    }
    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.querySelectorAll('[data-restore]').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn.getAttribute('data-restore'), btn.getAttribute('data-when')); });
    });
    document.getElementById('restore-cancel').addEventListener('click', closeModal);
    document.getElementById('restore-overlay').addEventListener('click', closeModal);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
    confirmInput.addEventListener('input', function () { submitBtn.disabled = confirmInput.value.trim().toUpperCase() !== 'RESTORE'; });
    form.addEventListener('submit', function () {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Restoring... please wait';
    });
});
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

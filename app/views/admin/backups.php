<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<?php
// Plain-language descriptions of where each backup came from.
$kindLabels = [
    'manual'      => ['Saved by you', 'bg-slate-50 text-slate-700 border-slate-200'],
    'scheduled'   => ['Saved automatically', 'bg-slate-50 text-slate-700 border-slate-200'],
    'pre-restore' => ['Safety copy before restore', 'bg-amber-50 text-amber-800 border-amber-200'],
    'uploaded'    => ['Added from file', 'bg-slate-50 text-slate-700 border-slate-200'],
];

$usableBackups = array_values(array_filter($backups, fn($b) => $b['complete']));
$lastBackup = $usableBackups[0] ?? null;
$daysSince = $lastBackup ? (int) floor((time() - $lastBackup['mtime']) / 86400) : null;
$stale = $lastBackup === null || $daysSince >= 7;

function backup_friendly_ago(int $timestamp): string {
    $days = (int) floor((time() - $timestamp) / 86400);
    if ($days <= 0) {
        $hours = (int) floor((time() - $timestamp) / 3600);
        return $hours <= 0 ? 'just now' : $hours . ($hours === 1 ? ' hour ago' : ' hours ago');
    }
    return $days === 1 ? 'yesterday' : $days . ' days ago';
}
?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Backup &amp; Restore</h1>
        <p class="text-[13px] text-slate-500 mt-1">Keep a safe copy of applications, programs, announcements, and messages, and restore them if needed.</p>
    </div>
    <form method="POST" action="<?php echo base_url('admin/backups/create'); ?>" class="shrink-0" id="create-backup-form">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <button type="submit" id="create-backup-btn"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
            <i class="fas fa-save text-[11px]" id="create-backup-icon"></i>
            <span id="create-backup-label">Back up now</span>
        </button>
    </form>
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

<!-- Unified Summary Ledger Strip -->
<section aria-label="Backup status summary" class="mb-6 bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
        <div class="p-5 <?php echo $stale ? 'border-t-2 border-t-[#b91c1c]' : ''; ?>">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-slate-500">Last backup</span>
                <span class="h-2 w-2 rounded-full <?php echo $stale ? 'bg-amber-500' : 'bg-emerald-600'; ?>"></span>
            </div>
            <?php if ($lastBackup === null): ?>
                <div class="mt-2 text-lg font-bold text-slate-900 tracking-tight">No backup yet</div>
                <div class="mt-1.5 text-xs text-amber-700 font-medium">Create a backup now so your records are protected.</div>
            <?php else: ?>
                <div class="mt-2 text-lg font-bold text-slate-900 tracking-tight tabular-nums">
                    <?php echo htmlspecialchars(ucfirst(backup_friendly_ago($lastBackup['mtime']))); ?>
                </div>
                <div class="mt-1.5 text-xs text-slate-500 tabular-nums">
                    <?php echo date('M j, Y \a\t g:i A', $lastBackup['mtime']); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="p-5">
            <div class="text-xs font-medium text-slate-500">Backup health</div>
            <div class="mt-2 flex items-center gap-2">
                <span class="h-2 w-2 rounded-full <?php echo $stale ? 'bg-amber-500' : 'bg-emerald-600'; ?>"></span>
                <span class="text-lg font-bold text-slate-900 tracking-tight">
                    <?php echo $stale ? 'Backup recommended' : 'Up to date'; ?>
                </span>
            </div>
            <div class="mt-1.5 text-xs <?php echo $stale ? 'text-amber-700 font-medium' : 'text-slate-500'; ?>">
                <?php echo $stale ? 'Last copy is over 7 days old or missing.' : 'A recent verified copy is stored on the server.'; ?>
            </div>
        </div>

        <div class="p-5">
            <div class="text-xs font-medium text-slate-500">Ready backups</div>
            <div class="mt-2 text-[28px] leading-none font-bold text-slate-900 tracking-tight tabular-nums">
                <?php echo number_format(count($usableBackups)); ?>
            </div>
            <div class="mt-2 text-xs text-slate-500 tabular-nums">
                <?php echo number_format(count($backups)); ?> total saved on server
            </div>
        </div>
    </div>
</section>

<!-- Saved Backups Ledger -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Your saved backups</h2>
            <p class="text-xs text-slate-500 mt-0.5">The newest backup is at the top. Choose &ldquo;Restore&rdquo; to go back to how things were on that date.</p>
        </div>
        <span class="text-xs text-slate-400 tabular-nums shrink-0"><?php echo count($backups); ?> <?php echo count($backups) === 1 ? 'file' : 'files'; ?></span>
    </div>

    <?php if (empty($backups)): ?>
        <div class="py-10 px-5">
            <p class="text-sm font-semibold text-slate-800">Nothing saved yet</p>
            <p class="text-xs text-slate-500 mt-1">Press &ldquo;Back up now&rdquo; above to make your first backup.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500">
                        <th class="py-2.5 px-5">Backup date</th>
                        <th class="py-2.5 px-5">Source</th>
                        <th class="py-2.5 px-5">Status</th>
                        <th class="py-2.5 px-5">Size</th>
                        <th class="py-2.5 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php foreach ($backups as $b):
                        $usable = $b['complete'];
                        [$kindText, $kindClass] = $kindLabels[$b['kind']] ?? $kindLabels['manual'];
                        $when = date('F j, Y \a\t g:i A', $b['mtime']);
                    ?>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3.5 px-5 font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                            <?php echo htmlspecialchars($when); ?>
                        </td>
                        <td class="py-3.5 px-5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded border text-xs font-medium <?php echo $kindClass; ?>">
                                <?php echo htmlspecialchars($kindText); ?>
                            </span>
                        </td>
                        <td class="py-3.5 px-5 whitespace-nowrap">
                            <?php if ($usable): ?>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                    Ready to use
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span>
                                    Damaged &ndash; cannot be used
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-5 text-xs text-slate-600 tabular-nums whitespace-nowrap">
                            <?php echo $usable ? htmlspecialchars(backup_format_bytes($b['size'])) : '&mdash;'; ?>
                        </td>
                        <td class="py-3.5 px-5 text-right whitespace-nowrap">
                            <div class="inline-flex flex-wrap items-center justify-end gap-3">
                                <?php if ($usable): ?>
                                <a href="<?php echo escape_output(base_url('admin/backups/download?file=' . rawurlencode($b['name'])), 'attr'); ?>"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                    <i class="fas fa-download text-[11px] text-slate-500"></i>
                                    <span>Download</span>
                                </a>
                                <button type="button"
                                        data-restore="<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>"
                                        data-when="<?php echo htmlspecialchars($when, ENT_QUOTES); ?>"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition-colors">
                                    <i class="fas fa-undo text-[11px]"></i>
                                    <span>Restore</span>
                                </button>
                                <?php endif; ?>
                                <form method="POST" action="<?php echo base_url('admin/backups/delete'); ?>" class="inline"
                                      data-confirm="You will no longer be able to restore from it. This cannot be undone."
                                      data-confirm-title="Delete this backup?"
                                      data-confirm-button="Yes, delete backup"
                                      data-confirm-tone="danger">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="file" value="<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>">
                                    <button type="submit"
                                            class="text-xs font-semibold text-slate-400 hover:text-[#b91c1c] transition-colors">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Add a backup file -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-slate-200">
        <h2 class="text-sm font-bold text-slate-900">Add a backup from your computer</h2>
        <p class="text-xs text-slate-500 mt-0.5">Moving to a new computer or lost your saved backups? Choose a .sql backup file you saved earlier. Adding a file does not change your current information &ndash; you still have to press &ldquo;Restore&rdquo; to use it.</p>
    </div>
    <div class="p-5">
        <form method="POST" action="<?php echo base_url('admin/backups/upload'); ?>" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <div class="w-full sm:flex-1">
                <label for="backup_file" class="block text-xs font-semibold text-slate-700 mb-1.5">Backup file (.sql)</label>
                <input type="file" id="backup_file" name="backup_file" accept=".sql" required
                       class="block w-full text-sm text-slate-600 rounded-lg border border-slate-300 bg-white p-1.5 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-100">
            </div>
            <button type="submit"
                    class="inline-flex items-center justify-center px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors shrink-0">
                Add backup
            </button>
        </form>
    </div>
</section>

<!-- Restore confirmation -->
<div id="restore-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="restore-title">
    <div id="restore-overlay" class="absolute inset-0 bg-slate-900/60"></div>
    <div class="relative w-full max-w-md rounded-lg bg-white border border-slate-200 max-h-[90vh] overflow-y-auto">
        <div class="h-1.5 bg-[#b91c1c]"></div>
        <div class="p-6">
            <div class="mb-4">
                <h3 id="restore-title" class="text-base font-bold text-slate-900">Go back to this backup?</h3>
                <p class="text-xs text-slate-500 mt-1 tabular-nums">Backup of <span id="restore-when" class="font-semibold text-slate-800"></span></p>
            </div>
            <ul class="text-xs text-slate-600 space-y-2 mb-5 list-disc pl-5 leading-relaxed">
                <li>Everything in the system will go back to <strong class="text-slate-800">how it was on that date</strong>.</li>
                <li>Anything added or changed <strong class="text-slate-800">after</strong> that date will be lost, including new applications.</li>
                <li>We first save a safety copy of what you have now, so you can undo this if needed.</li>
                <li>The public website shows a &ldquo;maintenance&rdquo; message for a short moment while this happens.</li>
            </ul>
            <form method="POST" action="<?php echo base_url('admin/backups/restore'); ?>" id="restore-form">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="file" id="restore-file-input" value="">
                <label for="restore-confirm" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    To confirm, type <span class="font-bold text-slate-900">RESTORE</span> below
                </label>
                <input type="text" id="restore-confirm" name="confirm" autocomplete="off" placeholder="Type RESTORE here"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                <div class="mt-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" id="restore-cancel"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        No, keep things as they are
                    </button>
                    <button type="submit" id="restore-submit" disabled
                            class="rounded-lg bg-[#b91c1c] hover:bg-[#991b1b] px-4 py-2 text-xs font-semibold text-white transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                        Yes, restore
                    </button>
                </div>
            </form>
        </div>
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
    var createForm = document.getElementById('create-backup-form');
    if (createForm) {
        createForm.addEventListener('submit', function () {
            var btn = document.getElementById('create-backup-btn');
            var label = document.getElementById('create-backup-label');
            var icon = document.getElementById('create-backup-icon');
            if (btn) btn.disabled = true;
            if (label) label.textContent = 'Backing up...';
            if (icon) { icon.classList.remove('fa-save'); icon.classList.add('fa-circle-notch', 'fa-spin'); }
        });
    }
});
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

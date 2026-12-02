<?php
$programCount = is_array($allPrograms ?? null) ? count($allPrograms) : 0;
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Programs</h1>
        <p class="text-[13px] text-slate-500 mt-1">Manage the assistance programs available to residents.</p>
    </div>
    <button type="button" onclick="openAddProgramModal()"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors self-start sm:self-auto">
        <i class="fas fa-plus text-[11px]"></i>
        <span>Add program</span>
    </button>
</div>

<?php if (!empty($_SESSION['success_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-900 border border-emerald-200 text-sm flex items-center gap-2.5">
        <i class="fas fa-check-circle text-emerald-600 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
    </div>
<?php endif; ?>

<!-- Minimal Programs List -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">Assistance programs</h2>
        <span class="text-xs font-medium text-slate-500 tabular-nums">
            <?php echo number_format($programCount); ?> <?php echo $programCount === 1 ? 'program' : 'programs'; ?>
        </span>
    </div>

    <?php if (!empty($allPrograms)): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500">
                        <th class="py-3 px-5">Program</th>
                        <th class="py-3 px-5">Status</th>
                        <th class="py-3 px-5">Applications</th>
                        <th class="py-3 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php foreach ($allPrograms as $program): ?>
                        <?php
                        $isActive = ($program['status'] ?? 'active') === 'active';
                        $progStatusColor = $isActive ? 'text-emerald-700' : 'text-slate-500';
                        $progDotColor = $isActive ? 'bg-emerald-600' : 'bg-slate-400';
                        $totalApps = (int)($program['stats_total'] ?? 0);
                        ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 text-slate-400 w-4 text-center shrink-0">
                                        <i class="fas fa-<?php echo htmlspecialchars($program['icon'] ?? 'folder'); ?> text-xs"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900">
                                            <?php echo htmlspecialchars($program['name'] ?? ''); ?>
                                        </div>
                                        <?php if (!empty($program['description'])): ?>
                                            <div class="text-xs text-slate-500 mt-0.5 line-clamp-1">
                                                <?php echo htmlspecialchars($program['description']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold <?php echo $progStatusColor; ?>">
                                    <span class="h-1.5 w-1.5 rounded-full <?php echo $progDotColor; ?>"></span>
                                    <?php echo htmlspecialchars(ucfirst($program['status'] ?? 'active')); ?>
                                </span>
                            </td>
                            <td class="py-4 px-5 whitespace-nowrap">
                                <a href="<?php echo base_url('admin/requests?type=' . urlencode($program['name'])); ?>"
                                   class="text-xs font-semibold text-slate-700 hover:text-[#b91c1c] hover:underline tabular-nums">
                                    <?php echo number_format($totalApps); ?>
                                </a>
                            </td>
                            <td class="py-4 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3">
                                    <a href="<?php echo base_url('admin/programs/edit?id=' . (int)$program['id']); ?>"
                                       class="text-xs font-semibold text-slate-700 hover:text-[#b91c1c] hover:underline">
                                        Edit
                                    </a>
                                    <form method="POST" action="<?php echo base_url('admin/programs/delete'); ?>" class="inline"
                                          data-confirm="This program and its settings will be removed. Applications already received are not deleted."
                                          data-confirm-title="Delete this program?"
                                          data-confirm-button="Yes, delete program"
                                          data-confirm-tone="danger">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int)$program['id']; ?>">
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
    <?php else: ?>
        <div class="p-6">
            <div class="max-w-md">
                <p class="text-sm font-semibold text-slate-900">No programs created yet</p>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Add an assistance program so residents can apply through the public portal.
                </p>
                <div class="mt-4">
                    <button type="button" onclick="openAddProgramModal()"
                            class="inline-flex items-center gap-2 px-3.5 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>Add program</span>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Add Program Modal -->
<div id="programModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[100] p-4 overflow-y-auto">
    <div class="bg-white rounded-lg border border-slate-200 max-w-md w-full my-8 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white">
            <h2 class="text-sm font-bold text-slate-900">Add program</h2>
            <button type="button" onclick="closeModal()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
        <form method="POST" action="<?php echo base_url('admin/programs/create'); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <div class="p-5 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Program name</label>
                    <input type="text" name="name" required placeholder="E.g., Scholarship Program"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Description</label>
                    <textarea name="description" placeholder="Describe the program…" rows="3"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Icon (Font Awesome name)</label>
                    <input type="text" name="icon" placeholder="book, heart, bus…"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                    <select name="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeModal()"
                        class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                    Create program
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddProgramModal() {
    document.getElementById('programModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('programModal').classList.add('hidden');
}

document.getElementById('programModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

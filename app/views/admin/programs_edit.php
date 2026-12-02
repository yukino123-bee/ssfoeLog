<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Program</h1>
        <p class="text-[13px] text-slate-500 mt-1">Update the details and availability of this assistance program.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?php echo base_url('admin/programs'); ?>"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
            <i class="fas fa-arrow-left text-[11px]"></i>
            <span>Back to programs</span>
        </a>
    </div>
</div>

<?php if (!empty($_SESSION['error_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center gap-2.5">
        <i class="fas fa-exclamation-circle text-rose-600 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Edit Program Form (8 cols) -->
    <div class="lg:col-span-8">
        <form method="POST" action="<?php echo base_url('admin/programs/update'); ?>"
              class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo (int)($program['id'] ?? 0); ?>">

            <div class="p-6 space-y-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Program details</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Information displayed to residents on the application portal.</p>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Program name *</label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo htmlspecialchars($program['name'] ?? ''); ?>"
                           placeholder="E.g., Educational Assistance"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-700 mb-1.5">Description</label>
                    <textarea id="description" name="description" rows="4"
                              placeholder="Brief description of the program…"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all"><?php echo htmlspecialchars($program['description'] ?? ''); ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="icon" class="block text-xs font-semibold text-slate-700 mb-1.5">Icon (Font Awesome)</label>
                        <input type="text" id="icon" name="icon"
                               value="<?php echo htmlspecialchars($program['icon'] ?? 'folder'); ?>"
                               placeholder="book, heart, bus…"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                        <select id="status" name="status"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                            <option value="active" <?php echo ($program['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($program['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <a href="<?php echo base_url('admin/programs'); ?>"
                   class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                    <span>Save changes</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Right Sidebar: Program Statistics & Actions (4 cols) -->
    <aside class="lg:col-span-4 space-y-6">
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Program statistics</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Total applications</span>
                    <span class="text-base font-bold text-slate-900 tabular-nums"><?php echo number_format($program['stats_total'] ?? 0); ?></span>
                </div>
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Pending</span>
                    <span class="text-sm font-bold text-amber-700 tabular-nums"><?php echo number_format($program['stats_pending'] ?? 0); ?></span>
                </div>
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Approved</span>
                    <span class="text-sm font-bold text-emerald-700 tabular-nums"><?php echo number_format($program['stats_approved'] ?? 0); ?></span>
                </div>
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Rejected</span>
                    <span class="text-sm font-bold text-rose-700 tabular-nums"><?php echo number_format($program['stats_rejected'] ?? 0); ?></span>
                </div>
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <span class="text-slate-500">Reviewed</span>
                    <span class="text-sm font-bold text-slate-800 tabular-nums"><?php echo number_format($program['stats_completed'] ?? 0); ?></span>
                </div>
            </div>
        </section>

        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="p-5">
                <h3 class="text-sm font-bold text-slate-900">Remove program</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Removing this program hides it from new applications. Existing submitted applications are preserved.
                </p>
                <form method="POST" action="<?php echo base_url('admin/programs/delete'); ?>" class="mt-4"
                      data-confirm="This program and its settings will be removed. Applications already received are not deleted."
                      data-confirm-title="Delete this program?"
                      data-confirm-button="Yes, delete program"
                      data-confirm-tone="danger">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="id" value="<?php echo (int)($program['id'] ?? 0); ?>">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 bg-white hover:bg-rose-50 text-rose-700 border border-rose-300 rounded-lg text-xs font-semibold transition-colors">
                        <i class="fas fa-trash text-[11px]"></i>
                        <span>Delete program</span>
                    </button>
                </form>
            </div>
        </section>
    </aside>
</div>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Announcement</h1>
        <p class="text-[13px] text-slate-500 mt-1">Update the announcement details and target audience below.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?php echo base_url('admin/announcements'); ?>"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
            <i class="fas fa-arrow-left text-[11px]"></i>
            <span>Back to announcements</span>
        </a>
    </div>
</div>

<?php if (!empty($_SESSION['error_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center gap-2.5">
        <i class="fas fa-exclamation-circle text-rose-600 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
    </div>
<?php endif; ?>

<div class="max-w-3xl">
    <form method="POST" action="<?php echo base_url('admin/announcements/update'); ?>"
          class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <input type="hidden" name="id" value="<?php echo (int)($announcement['id'] ?? 0); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="p-6 space-y-5">
            <div>
                <label for="title" class="block text-xs font-semibold text-slate-700 mb-1.5">Title</label>
                <input type="text" id="title" name="title" required
                       value="<?php echo htmlspecialchars($announcement['title'] ?? ''); ?>"
                       placeholder="Announcement title…"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
            </div>

            <div>
                <label for="content" class="block text-xs font-semibold text-slate-700 mb-1.5">Content</label>
                <textarea id="content" name="content" required rows="8"
                          placeholder="Write your announcement…"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all font-mono"><?php echo htmlspecialchars($announcement['content'] ?? ''); ?></textarea>
                <p class="mt-1.5 text-xs text-slate-500">Markdown and line breaks are supported.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="priority" class="block text-xs font-semibold text-slate-700 mb-1.5">Priority</label>
                    <select id="priority" name="priority"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                        <option value="Normal" <?php echo ($announcement['priority'] ?? 'Normal') === 'Normal' ? 'selected' : ''; ?>>Normal</option>
                        <option value="High" <?php echo ($announcement['priority'] ?? '') === 'High' ? 'selected' : ''; ?>>High</option>
                        <option value="Urgent" <?php echo ($announcement['priority'] ?? '') === 'Urgent' ? 'selected' : ''; ?>>Urgent</option>
                    </select>
                </div>

                <div>
                    <label for="audience" class="block text-xs font-semibold text-slate-700 mb-1.5">Audience</label>
                    <select id="audience" name="audience"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                        <option value="All Beneficiaries" <?php echo ($announcement['audience'] ?? 'All Beneficiaries') === 'All Beneficiaries' ? 'selected' : ''; ?>>All Beneficiaries</option>
                        <option value="Approved Applicants" <?php echo ($announcement['audience'] ?? '') === 'Approved Applicants' ? 'selected' : ''; ?>>Approved Applicants</option>
                        <option value="Pending Review" <?php echo ($announcement['audience'] ?? '') === 'Pending Review' ? 'selected' : ''; ?>>Pending Review</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <a href="<?php echo base_url('admin/announcements'); ?>"
               class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                Cancel
            </a>
            <button type="submit"
                    class="px-5 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                Update announcement
            </button>
        </div>
    </form>
</div>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

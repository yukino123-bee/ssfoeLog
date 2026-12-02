<?php
$announcementCount = is_array($announcements ?? null) ? count($announcements) : 0;
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Announcements</h1>
        <p class="text-[13px] text-slate-500 mt-1">Post official advisories and payout or schedule updates for residents.</p>
    </div>
    <button type="button" onclick="openAnnouncementModal()"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors self-start sm:self-auto">
        <i class="fas fa-plus text-[11px]"></i>
        <span>New announcement</span>
    </button>
</div>

<?php if (!empty($_SESSION['success_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-900 border border-emerald-200 text-sm flex items-center gap-2.5">
        <i class="fas fa-check-circle text-emerald-600 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
    </div>
<?php endif; ?>
<?php if (!empty($_SESSION['error_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-rose-50 text-rose-900 border border-rose-200 text-sm flex items-center gap-2.5">
        <i class="fas fa-exclamation-circle text-rose-600 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
    </div>
<?php endif; ?>

<!-- Announcements Ledger (Full Width) -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-baseline gap-2.5">
            <h2 class="text-sm font-bold text-slate-900">Published announcements</h2>
            <span class="text-xs font-medium text-slate-500 tabular-nums">
                <?php echo number_format($announcementCount); ?> <?php echo $announcementCount === 1 ? 'post' : 'posts'; ?>
            </span>
        </div>
        <?php if ($announcementCount > 1): ?>
            <div class="flex items-center gap-2">
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px] pointer-events-none"></i>
                    <input id="annSearch" type="text" placeholder="Filter announcements..."
                           class="rounded-lg border border-slate-300 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-2 focus:ring-red-600/10 outline-none w-48 sm:w-56">
                </div>
                <select id="annPriorityFilter" aria-label="Filter by priority"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-[#b91c1c] outline-none">
                    <option value="">All priorities</option>
                    <option value="Urgent">Urgent</option>
                    <option value="High">High</option>
                    <option value="Normal">Normal</option>
                </select>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($announcements)): ?>
        <div id="announcementsList" class="divide-y divide-slate-200">
            <?php foreach ($announcements as $ann): ?>
                <?php
                $priority = $ann['priority'] ?? 'Normal';
                $prTextClass = 'text-slate-600';
                $prDotClass = 'bg-slate-400';
                $leftAccent = '';
                if ($priority === 'Urgent') {
                    $prTextClass = 'text-rose-700';
                    $prDotClass = 'bg-rose-600';
                    $leftAccent = 'border-l-2 border-l-[#b91c1c]';
                } elseif ($priority === 'High') {
                    $prTextClass = 'text-amber-700';
                    $prDotClass = 'bg-amber-500';
                    $leftAccent = 'border-l-2 border-l-amber-500';
                }
                ?>
                <article class="ann-row p-5 hover:bg-slate-50/70 transition-colors <?php echo $leftAccent; ?>"
                         data-priority="<?php echo htmlspecialchars($priority); ?>"
                         data-search="<?php echo htmlspecialchars(strtolower(($ann['title'] ?? '') . ' ' . ($ann['content'] ?? '') . ' ' . ($ann['audience'] ?? ''))); ?>">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <h3 class="text-[15px] font-bold text-slate-900">
                                    <?php echo htmlspecialchars($ann['title'] ?? ''); ?>
                                </h3>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold <?php echo $prTextClass; ?>">
                                    <span class="h-1.5 w-1.5 rounded-full <?php echo $prDotClass; ?>"></span>
                                    <?php echo htmlspecialchars($priority); ?>
                                </span>
                            </div>

                            <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-3xl">
                                <?php echo nl2br(htmlspecialchars($ann['content'] ?? '')); ?>
                            </p>

                            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span class="font-medium text-slate-700"><?php echo htmlspecialchars($ann['audience'] ?? 'All Beneficiaries'); ?></span>
                                <span class="text-slate-300">&middot;</span>
                                <span class="tabular-nums">Posted <?php echo formatDate($ann['created_at'] ?? ''); ?></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0 pt-0.5">
                            <a href="<?php echo base_url('admin/announcements/edit?id=' . (int)($ann['id'] ?? 0)); ?>"
                               class="text-xs font-semibold text-slate-700 hover:text-[#b91c1c] hover:underline">
                                Edit
                            </a>
                            <form method="POST" action="<?php echo base_url('admin/announcements/delete'); ?>" class="inline"
                                  data-confirm="It will no longer be shown to the public. This cannot be undone."
                                  data-confirm-title="Delete this announcement?"
                                  data-confirm-button="Yes, delete"
                                  data-confirm-tone="danger">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)($ann['id'] ?? 0); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <button type="submit"
                                        class="text-xs font-semibold text-slate-400 hover:text-[#b91c1c] transition-colors">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div id="annNoMatch" class="hidden p-6 text-xs text-slate-500">
            No announcements match your current filter.
        </div>
    <?php else: ?>
        <div class="p-8">
            <div class="max-w-md">
                <p class="text-sm font-semibold text-slate-900">No announcements published yet</p>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Announcements targeted to All Beneficiaries appear directly on the public portal banner.
                </p>
                <div class="mt-4">
                    <button type="button" onclick="openAnnouncementModal()"
                            class="inline-flex items-center gap-2 px-3.5 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>New announcement</span>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Create Announcement Modal -->
<div id="announcementModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
    <div class="bg-white rounded-lg border border-slate-200 max-w-xl w-full my-8 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-white">
            <div>
                <h2 class="text-sm font-bold text-slate-900">New announcement</h2>
                <p class="text-xs text-slate-500 mt-0.5">Published immediately for the selected audience.</p>
            </div>
            <button type="button" onclick="closeAnnouncementModal()" aria-label="Close modal"
                    class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
        <form method="POST" action="<?php echo base_url('admin/announcements'); ?>">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <div class="p-5 space-y-4">
                <div>
                    <label for="annTitle" class="block text-xs font-semibold text-slate-700 mb-1.5">Title</label>
                    <input id="annTitle" type="text" name="title" required placeholder="e.g., Educational Assistance Payout Schedule"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                </div>
                <div>
                    <label for="annContent" class="block text-xs font-semibold text-slate-700 mb-1.5">Message</label>
                    <textarea id="annContent" name="content" required rows="5" placeholder="Write the details residents need to know…"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all resize-y"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="annPriority" class="block text-xs font-semibold text-slate-700 mb-1.5">Priority</label>
                        <div class="relative">
                            <select id="annPriority" name="priority"
                                    class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-9 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                                <option value="Normal">Normal</option>
                                <option value="High">High</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                        </div>
                    </div>
                    <div>
                        <label for="annAudience" class="block text-xs font-semibold text-slate-700 mb-1.5">Audience</label>
                        <div class="relative">
                            <select id="annAudience" name="audience"
                                    class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-9 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                                <option value="All Beneficiaries">All Beneficiaries</option>
                                <option value="Approved Applicants">Approved Applicants</option>
                                <option value="Pending Review">Pending Review</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                        </div>
                    </div>
                </div>
                <p class="text-xs text-slate-400">
                    Tip: Choose <span class="font-semibold text-slate-600">All Beneficiaries</span> to display this announcement on the public portal homepage.
                </p>
            </div>
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeAnnouncementModal()"
                        class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                    Publish announcement
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAnnouncementModal() {
    var modal = document.getElementById('announcementModal');
    modal.classList.remove('hidden');
    var titleInput = document.getElementById('annTitle');
    if (titleInput) setTimeout(function() { titleInput.focus(); }, 30);
}

function closeAnnouncementModal() {
    document.getElementById('announcementModal').classList.add('hidden');
}

document.getElementById('announcementModal').addEventListener('click', function(e) {
    if (e.target === this) closeAnnouncementModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAnnouncementModal();
    }
});

(function () {
    var searchEl = document.getElementById('annSearch');
    var priorityEl = document.getElementById('annPriorityFilter');
    var rows = document.querySelectorAll('.ann-row');
    var noMatch = document.getElementById('annNoMatch');
    if (!searchEl || !priorityEl || !rows.length) return;

    function filterAnnouncements() {
        var q = searchEl.value.trim().toLowerCase();
        var pr = priorityEl.value;
        var visible = 0;
        rows.forEach(function (row) {
            var matchText = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            var matchPriority = !pr || row.getAttribute('data-priority') === pr;
            var show = matchText && matchPriority;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        if (noMatch) noMatch.classList.toggle('hidden', visible > 0);
    }

    searchEl.addEventListener('input', filterAnnouncements);
    priorityEl.addEventListener('change', filterAnnouncements);
})();
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

<?php
$totalInquiries = is_array($inquiries ?? null) ? count($inquiries) : 0;
$unreadInquiries = 0;
if (!empty($inquiries)) {
    foreach ($inquiries as $inqItem) {
        if (empty($inqItem['is_read'])) {
            $unreadInquiries++;
        }
    }
}
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Inbox</h1>
        <p class="text-[13px] text-slate-500 mt-1 tabular-nums">
            Messages sent by residents through the public contact form<?php echo $unreadInquiries > 0 ? ' · ' . number_format($unreadInquiries) . ' unread' : ''; ?>.
        </p>
    </div>
    <?php if ($unreadInquiries > 0): ?>
        <form method="POST" action="<?php echo base_url('admin/inquiries'); ?>">
            <input type="hidden" name="mark_all_read" value="1">
            <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
            <button type="submit"
                    class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                <i class="fas fa-check-double text-[11px] text-slate-500"></i>
                <span>Mark all as read</span>
            </button>
        </form>
    <?php endif; ?>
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

<!-- Inquiries Ledger -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-4">
            <?php if ($totalInquiries > 0): ?>
                <div class="inline-flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80" role="tablist" aria-label="Filter messages">
                    <button type="button" data-filter="all" role="tab" aria-selected="true"
                            class="inq-tab px-2.5 py-1 text-xs font-semibold rounded-md bg-white text-slate-900 shadow-xs transition-colors">
                        All <span class="text-slate-400 tabular-nums ml-0.5"><?php echo number_format($totalInquiries); ?></span>
                    </button>
                    <button type="button" data-filter="unread" role="tab" aria-selected="false"
                            class="inq-tab px-2.5 py-1 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 transition-colors">
                        Unread <span class="text-slate-400 tabular-nums ml-0.5"><?php echo number_format($unreadInquiries); ?></span>
                    </button>
                </div>
            <?php else: ?>
                <h2 class="text-sm font-bold text-slate-900">Messages</h2>
                <span class="text-xs text-slate-500 tabular-nums">0 total</span>
            <?php endif; ?>
        </div>

        <?php if ($totalInquiries > 0): ?>
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px] pointer-events-none"></i>
                <input id="inqSearch" type="text" placeholder="Search sender or subject..."
                       class="rounded-lg border border-slate-300 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-2 focus:ring-red-600/10 outline-none w-full sm:w-60">
            </div>
        <?php endif; ?>
    </div>

    <div class="divide-y divide-slate-200">
        <?php if (empty($inquiries)): ?>
            <div class="p-8">
                <div class="max-w-md">
                    <p class="text-sm font-semibold text-slate-900">No messages yet</p>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Resident inquiries submitted through the public contact form will appear here so you can reply or mark them read.
                    </p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($inquiries as $inq): ?>
                <?php
                $isUnread = empty($inq['is_read']);
                $inqId = (int)($inq['id'] ?? 0);
                $replySubject = !empty($inq['subject']) ? 'Re: ' . $inq['subject'] : 'Re: SSFO Inquiry';
                $mailtoHref = 'mailto:' . rawurlencode((string)($inq['email'] ?? '')) . '?subject=' . rawurlencode($replySubject);
                ?>
                <article class="inq-row p-5 transition-colors hover:bg-slate-50/70 <?php echo $isUnread ? 'border-l-2 border-l-[#b91c1c] bg-rose-50/20' : ''; ?>"
                         id="inq-<?php echo $inqId; ?>"
                         data-unread="<?php echo $isUnread ? '1' : '0'; ?>"
                         data-search="<?php echo htmlspecialchars(strtolower(($inq['name'] ?? '') . ' ' . ($inq['email'] ?? '') . ' ' . ($inq['subject'] ?? '') . ' ' . ($inq['message'] ?? ''))); ?>">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                <h3 class="text-sm font-bold <?php echo $isUnread ? 'text-slate-900' : 'text-slate-700'; ?>">
                                    <?php echo htmlspecialchars($inq['name'] ?? ''); ?>
                                </h3>
                                <?php if ($isUnread): ?>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#b91c1c]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#b91c1c]"></span>
                                        New
                                    </span>
                                <?php endif; ?>
                                <span class="text-xs text-slate-400 tabular-nums">
                                    &middot; <?php echo date('M d, Y h:i A', strtotime($inq['created_at'] ?? 'now')); ?>
                                </span>
                            </div>

                            <div class="text-xs text-slate-500 mt-0.5">
                                <a href="<?php echo htmlspecialchars($mailtoHref); ?>" class="hover:text-[#b91c1c] hover:underline transition-colors">
                                    <?php echo htmlspecialchars($inq['email'] ?? ''); ?>
                                </a>
                            </div>

                            <?php if (!empty($inq['subject'])): ?>
                                <p class="text-xs font-semibold text-slate-800 mt-2.5">
                                    <?php echo htmlspecialchars($inq['subject']); ?>
                                </p>
                            <?php endif; ?>

                            <p class="mt-2 text-slate-700 text-sm leading-relaxed bg-slate-50 border border-slate-200 px-4 py-3 rounded-lg whitespace-pre-wrap max-w-3xl"><?php echo htmlspecialchars($inq['message'] ?? ''); ?></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 shrink-0 md:pt-0.5">
                            <a href="<?php echo htmlspecialchars($mailtoHref); ?>"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                                <i class="fas fa-reply text-[11px] text-slate-500"></i>
                                <span>Reply</span>
                            </a>
                            <?php if ($isUnread): ?>
                                <button type="button" onclick="markAsRead(<?php echo $inqId; ?>)"
                                        class="text-xs font-semibold text-[#b91c1c] hover:text-[#7f1d1d] hover:underline">
                                    Mark read
                                </button>
                            <?php endif; ?>
                            <form method="POST" action="<?php echo base_url('admin/inquiries'); ?>" class="inline"
                                  data-confirm="This resident message will be permanently removed from your inbox."
                                  data-confirm-title="Delete this message?"
                                  data-confirm-button="Yes, delete"
                                  data-confirm-tone="danger">
                                <input type="hidden" name="csrf_token" value="<?php echo escape_output(generate_csrf_token(), 'attr'); ?>">
                                <input type="hidden" name="delete_id" value="<?php echo $inqId; ?>">
                                <button type="submit" class="text-xs font-semibold text-slate-400 hover:text-[#b91c1c] transition-colors">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <div id="inqNoMatch" class="hidden p-6 text-xs text-slate-500">
                No messages match your current filter.
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function markAsRead(id) {
    fetch('<?php echo base_url('admin/inquiries/read'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + encodeURIComponent(id) + '&csrf_token=' + encodeURIComponent('<?php echo generate_csrf_token(); ?>')
    })
    .then(function (response) { return response.json(); })
    .then(function (data) {
        if (data && data.status === 'success') {
            window.location.reload();
        }
    });
}

(function () {
    var tabs = document.querySelectorAll('.inq-tab');
    var searchEl = document.getElementById('inqSearch');
    var rows = document.querySelectorAll('.inq-row');
    var noMatch = document.getElementById('inqNoMatch');
    if (!rows.length) return;

    var activeFilter = 'all';

    function applyFilter() {
        var q = searchEl ? searchEl.value.trim().toLowerCase() : '';
        var visible = 0;
        rows.forEach(function (row) {
            var matchTab = activeFilter === 'all' || row.getAttribute('data-unread') === '1';
            var matchSearch = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            var show = matchTab && matchSearch;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        if (noMatch) noMatch.classList.toggle('hidden', visible > 0);
    }

    tabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.getAttribute('data-filter') || 'all';
            tabs.forEach(function (t) {
                var selected = t === btn;
                t.setAttribute('aria-selected', selected ? 'true' : 'false');
                t.classList.toggle('bg-white', selected);
                t.classList.toggle('text-slate-900', selected);
                t.classList.toggle('shadow-xs', selected);
                t.classList.toggle('text-slate-600', !selected);
            });
            applyFilter();
        });
    });

    if (searchEl) {
        searchEl.addEventListener('input', applyFilter);
    }
})();
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

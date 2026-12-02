<?php
$totalNotifications = is_array($notifications ?? null) ? count($notifications) : 0;
$unreadNotifications = 0;
if (!empty($notifications)) {
    foreach ($notifications as $notifItem) {
        if (empty($notifItem['is_read'])) {
            $unreadNotifications++;
        }
    }
}
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Notifications</h1>
        <p class="text-[13px] text-slate-500 mt-1 tabular-nums">
            System activity and status updates<?php echo $unreadNotifications > 0 ? ' · ' . number_format($unreadNotifications) . ' unread' : ''; ?>.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form method="POST" action="<?php echo base_url('admin/notifications'); ?>">
            <input type="hidden" name="mark_all_read" value="1">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <button type="submit"
                    class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                <i class="fas fa-check-double text-[11px] text-slate-500"></i>
                <span>Mark all as read</span>
            </button>
        </form>
    </div>
</div>

<!-- Notifications Ledger -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-4">
        <h2 class="text-sm font-bold text-slate-900">Activity feed</h2>
        <span class="text-xs text-slate-500 tabular-nums"><?php echo number_format($totalNotifications); ?> total</span>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="p-8">
            <div class="max-w-md">
                <p class="text-sm font-semibold text-slate-900">No notifications</p>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    You're all caught up. New system events and application updates will appear here.
                </p>
            </div>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-200">
            <?php foreach ($notifications as $n): ?>
                <?php $isUnread = empty($n['is_read']); ?>
                <li class="px-5 py-4 hover:bg-slate-50/80 transition-colors <?php echo $isUnread ? 'border-l-2 border-l-[#b91c1c] bg-rose-50/20' : ''; ?>">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="mt-1.5 h-2 w-2 rounded-full shrink-0 <?php echo $isUnread ? 'bg-[#b91c1c]' : 'bg-slate-300'; ?>"></span>
                            <div class="min-w-0">
                                <p class="text-sm <?php echo $isUnread ? 'font-semibold text-slate-900' : 'font-normal text-slate-700'; ?>">
                                    <?php echo htmlspecialchars($n['message']); ?>
                                </p>
                                <p class="text-xs text-slate-400 mt-1 tabular-nums">
                                    <?php echo date('F j, Y, g:i a', strtotime($n['created_at'])); ?>
                                </p>
                            </div>
                        </div>
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?php echo htmlspecialchars($n['link']); ?>"
                               class="text-xs font-semibold text-[#b91c1c] hover:text-[#7f1d1d] hover:underline whitespace-nowrap shrink-0 mt-0.5">
                                View details
                            </a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

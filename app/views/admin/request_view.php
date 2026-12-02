<?php
$detail_rows = program_detail_display_rows($request['details'] ?? '{}', (int) ($request['id'] ?? 0));
$detail_fields = array_values(array_filter($detail_rows, fn($r) => ($r['type'] ?? '') === 'text'));
$detail_files = array_values(array_filter($detail_rows, fn($r) => ($r['type'] ?? '') === 'file'));

$name = htmlspecialchars($request['fullname'] ?? '');
$statusText = strtolower((string) ($request['status'] ?? ''));
$statusBadge = 'bg-slate-50 text-slate-700 border-slate-200';
$dotColor = 'bg-slate-400';
if ($statusText === 'pending') { $statusBadge = 'bg-amber-50 text-amber-800 border-amber-200'; $dotColor = 'bg-amber-500'; }
elseif ($statusText === 'approved') { $statusBadge = 'bg-emerald-50 text-emerald-800 border-emerald-200'; $dotColor = 'bg-emerald-600'; }
elseif ($statusText === 'rejected') { $statusBadge = 'bg-rose-50 text-rose-800 border-rose-200'; $dotColor = 'bg-rose-600'; }
elseif ($statusText === 'completed') { $statusBadge = 'bg-slate-100 text-slate-800 border-slate-300'; $dotColor = 'bg-slate-800'; }
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Breadcrumb -->
<div class="mb-4">
    <a href="<?php echo base_url('admin/requests'); ?>"
       class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-[#b91c1c] transition-colors">
        <i class="fas fa-arrow-left text-[11px]"></i>
        <span>Back to requests</span>
    </a>
</div>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight break-words min-w-0"><?php echo $name; ?></h1>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold border <?php echo $statusBadge; ?>">
                <span class="h-1.5 w-1.5 rounded-full <?php echo $dotColor; ?>"></span>
                <?php echo htmlspecialchars(ucfirst($statusText)); ?>
            </span>
        </div>
        <p class="text-[13px] text-slate-500 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 tabular-nums">
            <span>Application <span class="font-semibold text-slate-700">#<?php echo htmlspecialchars((string) ($request['id'] ?? '')); ?></span></span>
            <span class="text-slate-300">&middot;</span>
            <span>Submitted <?php echo formatDate($request['created_at'] ?? ''); ?></span>
            <span class="text-slate-300">&middot;</span>
            <span class="capitalize text-slate-700 font-medium"><?php echo htmlspecialchars($request['request_type'] ?? ''); ?> program</span>
            <span class="text-slate-300">&middot;</span>
            <a href="mailto:<?php echo htmlspecialchars($request['email'] ?? ''); ?>" class="text-slate-600 hover:text-[#b91c1c] hover:underline break-all">
                <?php echo htmlspecialchars($request['email'] ?? ''); ?>
            </a>
        </p>
    </div>

    <?php if (($request['status'] ?? '') === 'pending'): ?>
    <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="rejectRequest(<?php echo (int) $request['id']; ?>)"
                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-rose-50 text-rose-700 border border-rose-300 rounded-lg text-xs font-semibold transition-colors">
            Reject
        </button>
        <button type="button" onclick="approveRequest(<?php echo (int) $request['id']; ?>)"
                class="inline-flex items-center justify-center px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
            Approve
        </button>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($_SESSION['success_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-center gap-2.5">
        <i class="fas fa-check text-emerald-700 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['error_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center gap-2.5" role="alert">
        <i class="fas fa-exclamation-circle text-rose-700 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- LEFT COLUMN: Main Details (8 cols) -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Application Information -->
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Application information</h2>
            </div>
            <div class="p-5">
                <?php if (!empty($detail_fields)): ?>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                        <?php foreach ($detail_fields as $row): ?>
                            <div class="border-b border-slate-100 pb-3.5">
                                <dt class="text-xs font-medium text-slate-500 mb-1"><?php echo htmlspecialchars($row['label']); ?></dt>
                                <dd class="text-sm font-semibold text-slate-900 break-words"><?php echo htmlspecialchars($row['value']); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php else: ?>
                    <div class="py-4">
                        <p class="text-sm font-semibold text-slate-800">No additional details provided</p>
                        <p class="text-xs text-slate-500 mt-1">This application did not include supplemental form fields.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Attached Documents -->
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900">Attached documents</h2>
                <a href="<?php echo escape_output(base_url('client/application-pdf?request_id=' . (int) ($request['id'] ?? 0)), 'attr'); ?>"
                   class="inline-flex items-center justify-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
                    <i class="fas fa-file-pdf text-[#b91c1c] text-[11px]"></i>
                    <span>Download full application (PDF)</span>
                </a>
            </div>
            <div class="p-5">
                <?php if (!empty($detail_files)): ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php foreach ($detail_files as $doc): ?>
                            <div class="flex items-start justify-between gap-3 p-4 rounded-lg bg-white border border-slate-200 hover:border-slate-300 transition-colors">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="h-9 w-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                        <i class="fas fa-file-alt text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900 line-clamp-2" title="<?php echo htmlspecialchars($doc['label']); ?>">
                                            <?php echo htmlspecialchars($doc['label']); ?>
                                        </p>
                                        <p class="text-xs text-slate-500 mt-0.5">Submitted document</p>
                                    </div>
                                </div>
                                <?php if (!empty($doc['href'])): ?>
                                    <a href="<?php echo htmlspecialchars($doc['href']); ?>" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 hover:text-[#b91c1c] border border-slate-300 text-xs font-semibold shrink-0 transition-colors"
                                       title="View Document">
                                        <span>Open</span>
                                        <i class="fas fa-external-link-alt text-[10px]"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="py-4">
                        <p class="text-sm font-semibold text-slate-800">No documents attached</p>
                        <p class="text-xs text-slate-500 mt-1">No supporting files were uploaded with this request.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

    </div>

    <!-- RIGHT COLUMN: Decision & History (4 cols) -->
    <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-6">

        <!-- Decision Form -->
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="h-1 bg-[#b91c1c]"></div>
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Your decision</h2>
            </div>

            <div class="p-5">
                <form method="POST" action="<?php echo base_url('admin/requests/update'); ?>" class="space-y-4">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) ($request['id'] ?? '')); ?>">
                    <input type="hidden" name="from" value="request">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                    <div>
                        <label for="statusSelect" class="block text-xs font-semibold text-slate-700 mb-1.5">Application status</label>
                        <div class="relative">
                            <?php
                            $statusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Reviewed'];
                            $currentStatus = (string) ($request['status'] ?? '');
                            $nextStatuses = Request::allowedNextStatuses($currentStatus);
                            ?>
                            <select id="statusSelect" name="status" <?php echo $nextStatuses ? '' : 'disabled'; ?>
                                    class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-9 py-2.5 text-sm font-medium text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none disabled:bg-slate-50 disabled:text-slate-500 disabled:cursor-not-allowed transition-all">
                                <option value="<?php echo htmlspecialchars($currentStatus); ?>" selected><?php echo htmlspecialchars($statusLabels[$currentStatus] ?? ucfirst($currentStatus)); ?> (current)</option>
                                <?php foreach ($nextStatuses as $next): ?>
                                    <option value="<?php echo htmlspecialchars($next); ?>"><?php echo htmlspecialchars($statusLabels[$next] ?? ucfirst($next)); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                        </div>
                        <?php if (!$nextStatuses): ?>
                            <p class="text-xs text-slate-500 mt-1.5">This decision is final and can no longer be changed.</p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="decisionRemarks" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Note for your team <span class="text-slate-400 font-normal">(optional)</span>
                        </label>
                        <textarea id="decisionRemarks" name="remarks" rows="3" placeholder="Add context for this change..."
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none resize-none transition-all"></textarea>
                    </div>

                    <button type="submit" <?php echo $nextStatuses ? '' : 'disabled'; ?>
                            class="w-full rounded-lg bg-[#b91c1c] hover:bg-[#991b1b] px-4 py-2.5 text-xs font-semibold text-white disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        Save decision
                    </button>
                </form>
            </div>
        </section>

        <!-- Activity History -->
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Decision history</h2>
            </div>

            <div class="p-5">
                <?php if (!empty($logs)): ?>
                    <div class="relative pl-4 border-l border-slate-200 space-y-5">
                        <?php foreach ($logs as $index => $log): ?>
                            <?php
                                $logStatus = strtolower($log['status_to']);
                                $logDot = 'bg-slate-400';
                                $logTextColor = 'text-slate-700';

                                if ($logStatus === 'approved') {
                                    $logDot = 'bg-emerald-600';
                                    $logTextColor = 'text-emerald-700';
                                } elseif ($logStatus === 'rejected') {
                                    $logDot = 'bg-rose-600';
                                    $logTextColor = 'text-rose-700';
                                } elseif ($logStatus === 'completed') {
                                    $logDot = 'bg-slate-800';
                                    $logTextColor = 'text-slate-900';
                                } elseif ($logStatus === 'pending') {
                                    $logDot = 'bg-amber-500';
                                    $logTextColor = 'text-amber-700';
                                }
                            ?>
                            <div class="relative">
                                <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white <?php echo $logDot; ?>"></span>
                                <div class="<?php echo $index === 0 ? 'bg-slate-50 p-3 rounded-lg border border-slate-200' : ''; ?>">
                                    <p class="text-xs font-medium text-slate-800">
                                        Status changed to <span class="capitalize font-semibold <?php echo $logTextColor; ?>"><?php echo htmlspecialchars($log['status_to']); ?></span>
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-1 tabular-nums">
                                        <?php echo date('M d, g:i A', strtotime($log['created_at'])); ?> &middot; <?php echo htmlspecialchars($log['admin_name'] ?? 'System'); ?>
                                    </p>
                                    <?php if (!empty($log['remarks'])): ?>
                                        <p class="mt-2 text-xs text-slate-600 bg-white px-3 py-2 rounded-lg border border-slate-200">
                                            <?php echo htmlspecialchars($log['remarks']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-xs text-slate-500">No status changes recorded yet.</p>
                <?php endif; ?>
            </div>
        </section>

    </aside>
</div>

<script>
(function () {
    var csrfToken = <?php echo json_encode(generate_csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var updateUrl = <?php echo json_encode(base_url('admin/requests/update'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    function appendHidden(form, name, value) {
        var el = document.createElement('input');
        el.type = 'hidden';
        el.name = name;
        el.value = value;
        form.appendChild(el);
    }

    function postDecision(id, status, remarks) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = updateUrl;
        appendHidden(form, 'id', String(id));
        appendHidden(form, 'status', status);
        appendHidden(form, 'remarks', remarks);
        appendHidden(form, 'from', 'request');
        appendHidden(form, 'csrf_token', csrfToken);
        document.body.appendChild(form);
        form.submit();
    }

    window.approveRequest = function (id) {
        AppDialog.confirm({
            title: 'Approve this application?',
            message: 'The applicant will be told that their application was approved.',
            confirmText: 'Yes, approve',
            cancelText: 'Not yet',
            tone: 'info'
        }).then(function (ok) {
            if (ok) { postDecision(id, 'approved', 'Approved by administrator'); }
        });
    };

    window.rejectRequest = function (id) {
        AppDialog.confirm({
            title: 'Reject this application?',
            message: 'The applicant will be told that their application was not approved.',
            confirmText: 'Yes, reject',
            cancelText: 'Not yet',
            tone: 'danger'
        }).then(function (ok) {
            if (ok) { postDecision(id, 'rejected', 'Rejected by administrator'); }
        });
    };

})();
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">All Requests</h1>
        <p class="text-[13px] text-slate-500 mt-1">Review and manage resident assistance applications across programs.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?php echo base_url('admin/requests/export-residents-pdf'); ?>"
           class="inline-flex items-center gap-2 px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
            <i class="fas fa-file-pdf text-[11px]"></i>
            <span>Export all residents (PDF)</span>
        </a>
    </div>
</div>

<!-- Filter Bar -->
<section aria-label="Filter applications" class="mb-6 bg-white border border-slate-200 rounded-lg p-5">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
        <!-- Search -->
        <div>
            <label for="searchInput" class="block text-xs font-semibold text-slate-700 mb-1.5">Search applications</label>
            <div class="relative">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="text" id="searchInput" placeholder="Name or email..."
                       class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 transition-all outline-none"
                       onkeyup="filterTable()">
            </div>
        </div>

        <!-- Program -->
        <div>
            <label for="typeFilter" class="block text-xs font-semibold text-slate-700 mb-1.5">Program</label>
            <div class="relative">
                <select id="typeFilter"
                        class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-9 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 transition-all outline-none"
                        onchange="filterTable()">
                    <option value="">All programs</option>
                    <option value="educational">Educational</option>
                    <option value="medical">Medical</option>
                    <option value="burial">Burial</option>
                    <option value="employment">Employment</option>
                    <option value="transportation">Transportation</option>
                </select>
                <i class="fas fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
            </div>
        </div>

        <!-- Status -->
        <div>
            <label for="statusFilter" class="block text-xs font-semibold text-slate-700 mb-1.5">Current status</label>
            <div class="relative">
                <select id="statusFilter"
                        class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-9 py-2.5 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 transition-all outline-none"
                        onchange="filterTable()">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="completed">Reviewed</option>
                </select>
                <i class="fas fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
            </div>
        </div>
    </div>
</section>

<!-- Applications Ledger Table -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="applicationsTable">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500">
                    <th class="py-3 px-5">Applicant</th>
                    <th class="py-3 px-5">Program</th>
                    <th class="py-3 px-5">Status</th>
                    <th class="py-3 px-5">Submitted</th>
                    <th class="py-3 px-5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                <?php
                if (!empty($requests)):
                    foreach ($requests as $request):
                        $statusRaw = strtolower((string)($request['status'] ?? ''));
                        $statusColor = 'text-slate-600';
                        $dotColor = 'bg-slate-400';
                        if ($statusRaw === 'pending') { $statusColor = 'text-amber-700'; $dotColor = 'bg-amber-500'; }
                        elseif ($statusRaw === 'approved') { $statusColor = 'text-emerald-700'; $dotColor = 'bg-emerald-600'; }
                        elseif ($statusRaw === 'rejected') { $statusColor = 'text-rose-700'; $dotColor = 'bg-rose-600'; }
                        elseif ($statusRaw === 'completed') { $statusColor = 'text-slate-800'; $dotColor = 'bg-slate-800'; }
                        $statusDisplay = $statusRaw === 'completed' ? 'Reviewed' : ucfirst($statusRaw);
                ?>
                <tr class="hover:bg-slate-50/80 transition-colors"
                    data-search="<?php echo strtolower($request['fullname'] . ' ' . $request['email']); ?>"
                    data-type="<?php echo htmlspecialchars($request['request_type'] ?? ''); ?>"
                    data-status="<?php echo htmlspecialchars($request['status'] ?? ''); ?>">
                    <td class="py-3.5 px-5" data-label="Applicant">
                        <div class="font-semibold text-slate-900">
                            <?php echo htmlspecialchars($request['fullname'] ?? ''); ?>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            <?php echo htmlspecialchars($request['email'] ?? ''); ?>
                        </div>
                    </td>
                    <td class="py-3.5 px-5 text-slate-600 capitalize" data-label="Program">
                        <?php echo htmlspecialchars($request['request_type'] ?? ''); ?>
                    </td>
                    <td class="py-3.5 px-5 whitespace-nowrap" data-label="Status">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold <?php echo $statusColor; ?>">
                            <span class="h-1.5 w-1.5 rounded-full <?php echo $dotColor; ?>"></span>
                            <?php echo htmlspecialchars($statusDisplay); ?>
                        </span>
                    </td>
                    <td class="py-3.5 px-5 text-xs text-slate-500 tabular-nums whitespace-nowrap" data-label="Submitted">
                        <?php echo date('M d, Y', strtotime($request['created_at'] ?? 'now')); ?>
                    </td>
                    <td class="py-3.5 px-5 text-right whitespace-nowrap row-actions">
                        <div class="inline-flex items-center justify-end gap-2">
                            <a href="<?php echo base_url('admin/requests/view?id=' . $request['id']); ?>"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors"
                               title="Review">
                                Open
                            </a>
                            <button type="button" onclick="quickApprove(<?php echo (int)$request['id']; ?>)"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-white hover:bg-slate-50 text-slate-700 hover:text-[#b91c1c] border border-slate-300 rounded-lg text-xs font-semibold transition-colors"
                                    title="Review &amp; approve">
                                <i class="fas fa-check text-[11px]"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5" class="py-12 px-5">
                        <div class="max-w-md">
                            <p class="text-sm font-semibold text-slate-800">No applications found</p>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                Resident assistance requests will appear here once submitted through the public portal.
                            </p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
    function filterTable() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const typeFilter = document.getElementById('typeFilter').value.toLowerCase();
        const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
        const table = document.getElementById('applicationsTable');
        const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

        for (let row of rows) {
            if (row.dataset.search) {
                const matchesSearch = row.dataset.search.includes(searchTerm);
                const matchesType = !typeFilter || row.dataset.type.toLowerCase() === typeFilter;
                const matchesStatus = !statusFilter || row.dataset.status.toLowerCase() === statusFilter;
                row.style.display = (matchesSearch && matchesType && matchesStatus) ? '' : 'none';
            }
        }
    }

    function quickApprove(id) {
        // Opens the review page; status is only changed from the Action Panel there.
        location.href = '<?php echo base_url('admin/requests/view?id='); ?>' + id;
    }

    function exportData() {
        window.location.href = '<?php echo base_url('admin/export/csv'); ?>';
    }
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

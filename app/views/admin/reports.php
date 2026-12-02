<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>
<?php
$rt = $report_type ?? 'individual';
$export_params = ['report_type' => $rt];
if ($rt === 'individual' && !empty($_GET['search'])) {
    $export_params['search'] = $_GET['search'];
}
if ($rt === 'program') {
    if (isset($_GET['program']) && $_GET['program'] !== '') {
        $export_params['program'] = $_GET['program'];
    }
    if (isset($_GET['prog_status']) && $_GET['prog_status'] !== '') {
        $export_params['prog_status'] = $_GET['prog_status'];
    }
}
foreach (['date_from', 'date_to'] as $dk) {
    if (!empty($_GET[$dk]) && is_string($_GET[$dk])) {
        $export_params[$dk] = $_GET[$dk];
    }
}
$sel_search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$sel_prog = $_GET['program'] ?? 'all';
$sel_stat = $_GET['prog_status'] ?? 'all';
$sel_from = is_string($_GET['date_from'] ?? null) ? $_GET['date_from'] : '';
$sel_to = is_string($_GET['date_to'] ?? null) ? $_GET['date_to'] : '';
$export_url = base_url('admin/reports/export?' . http_build_query($export_params));

$hasActiveFilters = ($sel_from !== '' || $sel_to !== '')
    || ($rt === 'individual' && $sel_search !== '')
    || ($rt === 'program' && ($sel_prog !== 'all' || $sel_stat !== 'all'));

$displayRequests = match ($rt) {
    'program' => $program_requests ?? [],
    default => $individual_results ?? [],
};
?>

<!-- Page Header -->
<div class="mb-6 pb-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Reports</h1>
        <p class="text-[13px] text-slate-500 mt-1">Filter resident applications below, then print or download the matching list as a PDF.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?php echo htmlspecialchars($export_url . '&format=html'); ?>"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-colors">
            <i class="fas fa-print text-[11px] text-slate-500"></i>
            <span>Print view</span>
        </a>
        <a href="<?php echo htmlspecialchars($export_url . '&format=pdf'); ?>"
           class="inline-flex items-center gap-2 px-4 py-2 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
            <i class="fas fa-file-pdf text-[11px]"></i>
            <span>Download PDF</span>
        </a>
    </div>
</div>

<!-- Unified Filter Panel -->
<section aria-label="Report filters" class="mb-6 bg-white border border-slate-200 rounded-lg overflow-hidden">
    <!-- Mode Tabs inside Panel Header -->
    <div class="px-5 border-b border-slate-200 flex items-center justify-between gap-4 bg-slate-50/70">
        <div class="flex items-center gap-6" role="tablist" aria-label="Report mode">
            <a href="?report_type=individual"
               role="tab"
               aria-selected="<?php echo $rt === 'individual' ? 'true' : 'false'; ?>"
               class="py-3.5 text-xs font-semibold border-b-2 -mb-px transition-colors <?php echo $rt === 'individual' ? 'border-[#b91c1c] text-[#b91c1c]' : 'border-transparent text-slate-500 hover:text-slate-900'; ?>">
                Search by applicant
            </a>
            <a href="?report_type=program"
               role="tab"
               aria-selected="<?php echo $rt === 'program' ? 'true' : 'false'; ?>"
               class="py-3.5 text-xs font-semibold border-b-2 -mb-px transition-colors <?php echo $rt === 'program' ? 'border-[#b91c1c] text-[#b91c1c]' : 'border-transparent text-slate-500 hover:text-slate-900'; ?>">
                Filter by program
            </a>
        </div>
        <?php if ($hasActiveFilters): ?>
            <a href="?report_type=<?php echo htmlspecialchars($rt); ?>"
               class="text-xs font-semibold text-slate-500 hover:text-[#b91c1c] hover:underline">
                Reset filters
            </a>
        <?php endif; ?>
    </div>

    <!-- Single-Form Controls -->
    <form method="GET" class="p-5">
        <input type="hidden" name="report_type" value="<?php echo htmlspecialchars($rt); ?>">

        <?php if ($rt === 'individual'): ?>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-5">
                    <label for="reportSearch" class="block text-xs font-semibold text-slate-700 mb-1.5">Applicant name or email</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        <input id="reportSearch" type="text" name="search"
                               value="<?php echo htmlspecialchars($sel_search); ?>"
                               placeholder="Type a name or email..."
                               class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label for="indDateFrom" class="block text-xs font-semibold text-slate-700 mb-1.5">From date</label>
                    <input id="indDateFrom" type="date" name="date_from" value="<?php echo htmlspecialchars($sel_from); ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 tabular-nums outline-none focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10">
                </div>
                <div class="md:col-span-2">
                    <label for="indDateTo" class="block text-xs font-semibold text-slate-700 mb-1.5">To date</label>
                    <input id="indDateTo" type="date" name="date_to" value="<?php echo htmlspecialchars($sel_to); ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 tabular-nums outline-none focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10">
                </div>
                <div class="md:col-span-3">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                        <i class="fas fa-filter text-[11px]"></i>
                        <span>Apply filters</span>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-3">
                    <label for="reportProgram" class="block text-xs font-semibold text-slate-700 mb-1.5">Program</label>
                    <div class="relative">
                        <select id="reportProgram" name="program"
                                class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-8 py-2 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                            <option value="all" <?php echo $sel_prog === 'all' ? 'selected' : ''; ?>>All programs</option>
                            <option value="educational" <?php echo $sel_prog === 'educational' ? 'selected' : ''; ?>>Educational</option>
                            <option value="medical" <?php echo $sel_prog === 'medical' ? 'selected' : ''; ?>>Medical</option>
                            <option value="burial" <?php echo $sel_prog === 'burial' ? 'selected' : ''; ?>>Burial</option>
                            <option value="employment" <?php echo $sel_prog === 'employment' ? 'selected' : ''; ?>>Employment</option>
                            <option value="transportation" <?php echo $sel_prog === 'transportation' ? 'selected' : ''; ?>>Transportation</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                    </div>
                </div>
                <div class="md:col-span-3">
                    <label for="reportStatus" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                    <div class="relative">
                        <select id="reportStatus" name="prog_status"
                                class="w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-8 py-2 text-sm text-slate-900 focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10 outline-none transition-all">
                            <option value="all" <?php echo $sel_stat === 'all' ? 'selected' : ''; ?>>All statuses</option>
                            <option value="pending" <?php echo $sel_stat === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $sel_stat === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $sel_stat === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="completed" <?php echo $sel_stat === 'completed' ? 'selected' : ''; ?>>Reviewed</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label for="progDateFrom" class="block text-xs font-semibold text-slate-700 mb-1.5">From date</label>
                    <input id="progDateFrom" type="date" name="date_from" value="<?php echo htmlspecialchars($sel_from); ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 tabular-nums outline-none focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10">
                </div>
                <div class="md:col-span-2">
                    <label for="progDateTo" class="block text-xs font-semibold text-slate-700 mb-1.5">To date</label>
                    <input id="progDateTo" type="date" name="date_to" value="<?php echo htmlspecialchars($sel_to); ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 tabular-nums outline-none focus:border-[#b91c1c] focus:ring-3 focus:ring-red-600/10">
                </div>
                <div class="md:col-span-2">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#b91c1c] hover:bg-[#991b1b] text-white rounded-lg text-xs font-semibold transition-colors">
                        <i class="fas fa-filter text-[11px]"></i>
                        <span>Apply</span>
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </form>
</section>

<!-- Report Results Table -->
<section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-4">
        <h2 class="text-sm font-bold text-slate-900">Matching applications</h2>
        <span class="text-xs font-medium text-slate-500 tabular-nums">
            <?php echo number_format(count($displayRequests)); ?> <?php echo count($displayRequests) === 1 ? 'record' : 'records'; ?>
        </span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500">
                    <th class="py-3 px-5">Applicant</th>
                    <th class="py-3 px-5">Program</th>
                    <th class="py-3 px-5">Status</th>
                    <th class="py-3 px-5">Date submitted</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                <?php if (!empty($displayRequests)): ?>
                    <?php foreach ($displayRequests as $req):
                        $statusRaw = strtolower((string)($req['status'] ?? ''));
                        $statusColor = 'text-slate-600';
                        $dotColor = 'bg-slate-400';
                        if ($statusRaw === 'pending') { $statusColor = 'text-amber-700'; $dotColor = 'bg-amber-500'; }
                        elseif ($statusRaw === 'approved') { $statusColor = 'text-emerald-700'; $dotColor = 'bg-emerald-600'; }
                        elseif ($statusRaw === 'rejected') { $statusColor = 'text-rose-700'; $dotColor = 'bg-rose-600'; }
                        elseif ($statusRaw === 'completed') { $statusColor = 'text-slate-800'; $dotColor = 'bg-slate-800'; }
                    ?>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3.5 px-5 font-semibold text-slate-900">
                            <?php echo htmlspecialchars($req['fullname'] ?? ''); ?>
                        </td>
                        <td class="py-3.5 px-5 capitalize text-slate-600">
                            <?php echo htmlspecialchars($req['request_type'] ?? ''); ?>
                        </td>
                        <td class="py-3.5 px-5 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold <?php echo $statusColor; ?>">
                                <span class="h-1.5 w-1.5 rounded-full <?php echo $dotColor; ?>"></span>
                                <?php echo htmlspecialchars(ucfirst($statusRaw)); ?>
                            </span>
                        </td>
                        <td class="py-3.5 px-5 text-slate-500 text-xs tabular-nums whitespace-nowrap">
                            <?php echo formatDate($req['created_at'] ?? ''); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="4" class="py-12 px-5">
                        <div class="max-w-md">
                            <p class="text-sm font-semibold text-slate-800">No matching applications</p>
                            <p class="text-xs text-slate-500 mt-1">
                                <?php echo $hasActiveFilters ? 'Try clearing or widening your filters above.' : 'Applications will show up here as soon as residents submit requests.'; ?>
                            </p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

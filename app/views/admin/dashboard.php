<?php
$mom_submissions_pct = $mom_submissions_pct ?? 0;
$program_breakdown = $program_breakdown ?? [];
$new_clients_month = (int)($new_clients_month ?? 0);
$active_today = (int)($active_today ?? 0);
$total = (int)($stats['total'] ?? 0);
$pending = (int)($stats['pending'] ?? 0);
$approved = (int)($stats['approved'] ?? 0);
$rejected = (int)($stats['rejected'] ?? 0);
$completed = (int)($stats['completed'] ?? 0);
$approval_rate = $total > 0 ? round(($approved / $total) * 100) : 0;
$application_trends = $application_trends ?? [
    'day'   => ['labels' => [], 'counts' => [], 'total' => 0, 'period' => 'last 14 days'],
    'week'  => ['labels' => [], 'counts' => [], 'total' => 0, 'period' => 'last 8 weeks'],
    'month' => ['labels' => [], 'counts' => [], 'total' => 0, 'period' => 'last 12 months'],
];
?>
<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<!-- Top Header -->
<div class="mb-6 pb-5 border-b border-slate-200">
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Assistance Overview</h1>
    <p class="text-[13px] text-slate-500 mt-1 tabular-nums">
        <?php echo number_format($new_clients_month); ?> submitted this month, <?php echo number_format($active_today); ?> active today
        <?php if ($mom_submissions_pct != 0): ?>
            <span class="ml-1.5 font-semibold <?php echo $mom_submissions_pct > 0 ? 'text-emerald-700' : 'text-rose-700'; ?>">
                (<?php echo $mom_submissions_pct > 0 ? '+' : ''; ?><?php echo $mom_submissions_pct; ?>% vs last month)
            </span>
        <?php endif; ?>
    </p>
</div>

<?php if (!empty($_SESSION['success_message'])): ?>
    <div class="mb-6 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-900 border border-emerald-200 text-sm flex items-center gap-2.5">
        <i class="fas fa-check text-emerald-700 text-xs shrink-0"></i>
        <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
    </div>
<?php endif; ?>

<!-- Unified Summary Ledger Strip -->
<section aria-label="Key metrics" class="mb-6 bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-slate-200">

        <a href="<?php echo base_url('admin/requests'); ?>"
           class="p-5 hover:bg-slate-50/80 transition-colors block">
            <div class="text-xs font-medium text-slate-500">Total requests</div>
            <div class="mt-2 text-[32px] leading-none font-bold text-slate-900 tracking-tight tabular-nums">
                <?php echo number_format($total); ?>
            </div>
            <div class="mt-2.5 text-xs text-slate-400 tabular-nums">
                All recorded applications
            </div>
        </a>

        <a href="<?php echo base_url('admin/requests?status=pending'); ?>"
           class="p-5 hover:bg-slate-50/80 transition-colors block <?php echo $pending > 0 ? 'border-t-2 lg:border-t-2 border-t-[#b91c1c]' : ''; ?>">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Awaiting review</span>
                <?php if ($pending > 0): ?>
                    <span class="h-2 w-2 rounded-full bg-amber-500" title="Pending items"></span>
                <?php endif; ?>
            </div>
            <div class="mt-2 text-[32px] leading-none font-bold text-slate-900 tracking-tight tabular-nums">
                <?php echo number_format($pending); ?>
            </div>
            <div class="mt-2.5 text-xs <?php echo $pending > 0 ? 'text-amber-700 font-medium' : 'text-slate-400'; ?>">
                <?php echo $pending > 0 ? 'Needs staff decision' : 'No pending items'; ?>
            </div>
        </a>

        <a href="<?php echo base_url('admin/requests?status=approved'); ?>"
           class="p-5 hover:bg-slate-50/80 transition-colors block">
            <div class="text-xs font-medium text-slate-500">Approved</div>
            <div class="mt-2 text-[32px] leading-none font-bold text-slate-900 tracking-tight tabular-nums">
                <?php echo number_format($approved); ?>
            </div>
            <div class="mt-2.5 text-xs text-slate-400 tabular-nums">
                <?php echo number_format($completed); ?> released &middot; <?php echo number_format($rejected); ?> declined
            </div>
        </a>

        <a href="<?php echo base_url('admin/reports'); ?>"
           class="p-5 hover:bg-slate-50/80 transition-colors block">
            <div class="text-xs font-medium text-slate-500">Approval rate</div>
            <div class="mt-2 text-[32px] leading-none font-bold text-slate-900 tracking-tight tabular-nums">
                <?php echo $approval_rate; ?>%
            </div>
            <div class="mt-3 h-1 w-full bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-[#b91c1c]" style="width: <?php echo $approval_rate; ?>%"></div>
            </div>
        </a>

    </div>
</section>

<!-- Center Applications Graph (Day / Week / Month) -->
<section aria-label="Applications over time" class="mb-6 bg-white border border-slate-200 rounded-lg overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Applications over time</h2>
            <p id="trend-summary" class="text-xs text-slate-500 mt-0.5 tabular-nums">
                <?php echo number_format((int)($application_trends['day']['total'] ?? 0)); ?> applied in the <?php echo htmlspecialchars($application_trends['day']['period'] ?? 'last 14 days'); ?>
            </p>
        </div>
        <div class="inline-flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80 self-start sm:self-auto" role="tablist" aria-label="Time range">
            <button type="button" data-range="day" role="tab" aria-selected="true"
                    class="trend-tab px-3 py-1.5 text-xs font-semibold rounded-md bg-white text-slate-900 shadow-xs transition-colors">
                Day
            </button>
            <button type="button" data-range="week" role="tab" aria-selected="false"
                    class="trend-tab px-3 py-1.5 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 transition-colors">
                Week
            </button>
            <button type="button" data-range="month" role="tab" aria-selected="false"
                    class="trend-tab px-3 py-1.5 text-xs font-semibold rounded-md text-slate-600 hover:text-slate-900 transition-colors">
                Month
            </button>
        </div>
    </div>
    <div class="p-5">
        <div class="relative h-64 w-full">
            <canvas id="applicationsTrendChart"></canvas>
        </div>
    </div>
</section>

<!-- Main Operational Grid -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Recent Applications Ledger (8 cols) -->
    <section class="lg:col-span-8 bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
            <div class="flex items-baseline gap-2.5">
                <h2 class="text-sm font-bold text-slate-900">Recent applications</h2>
                <span class="text-xs text-slate-400">Latest 5 entries</span>
            </div>
            <a href="<?php echo base_url('admin/requests'); ?>"
               class="text-xs font-semibold text-[#b91c1c] hover:text-[#7f1d1d] hover:underline transition-colors">
                View full list
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-500">
                        <th class="py-2.5 px-5">Applicant</th>
                        <th class="py-2.5 px-5">Program</th>
                        <th class="py-2.5 px-5">Submitted</th>
                        <th class="py-2.5 px-5">Status</th>
                        <th class="py-2.5 px-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php
                    $displayCount = min(5, count($recent_requests));
                    if ($displayCount === 0):
                    ?>
                    <tr>
                        <td colspan="5" class="py-12 px-5">
                            <div class="max-w-md">
                                <p class="text-sm font-semibold text-slate-800">No applications on file yet</p>
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Once residents submit assistance requests through the public portal, they will show up here for review.
                                </p>
                                <div class="mt-4 flex flex-wrap items-center gap-4 text-xs font-semibold">
                                    <a href="<?php echo base_url('admin/programs'); ?>" class="text-[#b91c1c] hover:text-[#7f1d1d] hover:underline">
                                        Manage programs
                                    </a>
                                    <a href="<?php echo base_url(''); ?>" target="_blank" rel="noopener" class="text-slate-600 hover:text-slate-900 hover:underline">
                                        Open public portal
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php else:
                        for ($j = 0; $j < $displayCount; $j++):
                            $req = $recent_requests[$j];
                            $statusText = strtolower((string)($req['status'] ?? ''));

                            $statusColor = 'text-slate-600';
                            $dotColor = 'bg-slate-400';
                            if ($statusText === 'pending') { $statusColor = 'text-amber-700'; $dotColor = 'bg-amber-500'; }
                            elseif ($statusText === 'approved') { $statusColor = 'text-emerald-700'; $dotColor = 'bg-emerald-600'; }
                            elseif ($statusText === 'rejected') { $statusColor = 'text-rose-700'; $dotColor = 'bg-rose-600'; }
                            elseif ($statusText === 'completed') { $statusColor = 'text-slate-800'; $dotColor = 'bg-slate-800'; }

                            $name = htmlspecialchars($req['fullname'] ?? 'Unknown');
                    ?>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3.5 px-5 font-semibold text-slate-900">
                            <?php echo $name; ?>
                        </td>
                        <td class="py-3.5 px-5 text-slate-600 capitalize">
                            <?php echo htmlspecialchars($req['request_type'] ?? ''); ?>
                        </td>
                        <td class="py-3.5 px-5 text-xs text-slate-500 tabular-nums whitespace-nowrap">
                            <?php echo date('M d, Y', strtotime($req['created_at'] ?? 'now')); ?>
                        </td>
                        <td class="py-3.5 px-5">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold <?php echo $statusColor; ?>">
                                <span class="h-1.5 w-1.5 rounded-full <?php echo $dotColor; ?>"></span>
                                <?php echo htmlspecialchars(ucfirst($statusText)); ?>
                            </span>
                        </td>
                        <td class="py-3.5 px-5 text-right whitespace-nowrap">
                            <a href="<?php echo base_url('admin/requests/view?id=' . (int)($req['id'] ?? 0)); ?>"
                               class="text-xs font-semibold text-slate-700 hover:text-[#b91c1c] hover:underline">
                                Open
                            </a>
                        </td>
                    </tr>
                    <?php endfor; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Right Column: Program Distribution (4 cols) -->
    <section class="lg:col-span-4 bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">By program</h2>
            <a href="<?php echo base_url('admin/programs'); ?>" class="text-xs font-semibold text-slate-500 hover:text-slate-900">
                Edit
            </a>
        </div>

        <div class="divide-y divide-slate-100">
            <?php
            $programs = [
                'educational'    => 'Educational',
                'medical'        => 'Medical',
                'burial'         => 'Burial',
                'employment'     => 'Employment',
                'transportation' => 'Transportation',
            ];

            $maxTot = 1;
            foreach ($programs as $prog => $label) {
                $row = $program_breakdown[$prog] ?? ['total' => 0];
                if ((int)($row['total'] ?? 0) > $maxTot) {
                    $maxTot = (int)($row['total'] ?? 0);
                }
            }

            foreach ($programs as $prog => $label):
                $row = $program_breakdown[$prog] ?? ['total' => 0, 'pending' => 0];
                $tot = (int)($row['total'] ?? 0);
                $progPending = (int)($row['pending'] ?? 0);
                $barPct = $tot > 0 ? max(4, round(($tot / $maxTot) * 100)) : 0;
                $sharePct = $total > 0 ? round(($tot / $total) * 100) : 0;
            ?>
            <a href="<?php echo base_url('admin/requests?type=' . urlencode($prog)); ?>"
               class="block px-5 py-3.5 hover:bg-slate-50 transition-colors">
                <div class="flex items-baseline justify-between gap-2 mb-2">
                    <span class="text-[13px] font-semibold text-slate-800">
                        <?php echo $label; ?>
                        <?php if ($progPending > 0): ?>
                            <span class="ml-1.5 text-[11px] font-medium text-amber-700 tabular-nums"><?php echo $progPending; ?> pending</span>
                        <?php endif; ?>
                    </span>
                    <span class="text-[13px] font-bold text-slate-900 tabular-nums">
                        <?php echo number_format($tot); ?>
                        <span class="text-[11px] font-normal text-slate-400 ml-1"><?php echo $sharePct; ?>%</span>
                    </span>
                </div>
                <div class="h-1 w-full bg-slate-100 overflow-hidden">
                    <div class="h-full bg-[#b91c1c]" style="width: <?php echo $barPct; ?>%"></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<script src="<?php echo asset_url('js/chart.umd.min.js'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('applicationsTrendChart');
    if (!canvas || typeof Chart === 'undefined') return;

    var trendData = <?php echo json_encode($application_trends, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var summaryEl = document.getElementById('trend-summary');
    var tabs = document.querySelectorAll('.trend-tab');
    var activeRange = 'day';

    function formatSummary(range) {
        var bucket = trendData[range] || { total: 0, period: '' };
        var count = Number(bucket.total || 0);
        return count.toLocaleString() + ' applied in the ' + (bucket.period || '');
    }

    var chart = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: (trendData[activeRange] && trendData[activeRange].labels) || [],
            datasets: [{
                label: 'Applications',
                data: (trendData[activeRange] && trendData[activeRange].counts) || [],
                backgroundColor: '#b91c1c',
                hoverBackgroundColor: '#991b1b',
                borderRadius: 4,
                borderSkipped: false,
                maxBarThickness: 32
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    padding: 10,
                    cornerRadius: 6,
                    displayColors: false,
                    callbacks: {
                        label: function (ctx) {
                            var v = ctx.parsed.y || 0;
                            return v + (v === 1 ? ' application' : ' applications');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: '#e2e8f0' },
                    ticks: {
                        color: '#64748b',
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 }
                    }
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: 5,
                    border: { display: false },
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        precision: 0,
                        color: '#64748b',
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 }
                    }
                }
            }
        }
    });

    tabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var range = btn.getAttribute('data-range');
            if (!trendData[range] || range === activeRange) return;
            activeRange = range;

            tabs.forEach(function (t) {
                var isSelected = t === btn;
                t.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                t.classList.toggle('bg-white', isSelected);
                t.classList.toggle('text-slate-900', isSelected);
                t.classList.toggle('shadow-xs', isSelected);
                t.classList.toggle('text-slate-600', !isSelected);
            });

            chart.data.labels = trendData[range].labels || [];
            chart.data.datasets[0].data = trendData[range].counts || [];
            chart.update();

            if (summaryEl) {
                summaryEl.textContent = formatSummary(range);
            }
        });
    });
});
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

<?php require_once APP_PATH . '/views/layouts/admin_layout_open.php'; ?>

<style>
  .pdfb-steps{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid #e2e8f0;border-radius:14px;background:#fff;overflow:hidden}
  .pdfb-step{padding:12px 16px;color:#64748b;font-size:13px;font-weight:700;text-align:center;border-right:1px solid #e2e8f0}
  .pdfb-step:last-child{border-right:0}
  .pdfb-step b{display:inline-grid;place-items:center;width:24px;height:24px;margin-right:7px;border-radius:50%;background:#ffe4e6;color:#e11d48}
  .pdfb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px}
  .pdfb-card{background:#fff;border:1px solid #e2e8f0;border-radius:15px;overflow:hidden;box-shadow:0 6px 18px rgba(15,23,42,.06);transition:.18s}
  .pdfb-card:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(15,23,42,.1)}
  .pdfb-card.dragging{opacity:.4;border-color:#e11d48}
  .pdfb-card.drag-over{outline:2px dashed #e11d48;outline-offset:2px}
  .pdfb-preview{height:240px;background:#f1f5f9;display:grid;place-items:center;padding:12px;overflow:hidden;position:relative}
  .pdfb-preview img{max-width:100%;max-height:100%;object-fit:contain;box-shadow:0 3px 10px rgba(15,23,42,.18);transition:transform .2s;background:#fff}
  .pdfb-doc-sheet{width:155px;height:208px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:12px;box-shadow:0 4px 12px rgba(15,23,42,.1);display:flex;flex-direction:column;justify-content:space-between}
  .pdfb-drag{cursor:grab;color:#94a3b8;margin-right:4px;user-select:none}
  .pdfb-footer{position:sticky;bottom:14px;z-index:20;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-top:22px;padding:14px 18px;border:1px solid rgba(226,232,240,.95);border-radius:14px;background:rgba(255,255,255,.94);box-shadow:0 12px 30px rgba(15,23,42,.1);backdrop-filter:blur(10px)}
  @media(max-width:700px){.pdfb-steps{grid-template-columns:1fr}.pdfb-step{border-right:0;border-bottom:1px solid #e2e8f0;text-align:left}}
</style>

<div class="max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 tracking-tight">Residents PDF Export Builder</h1>
            <p class="mt-1 text-gray-500 text-sm">Review, arrange, rotate, and export all submitted resident data and documents into one combined PDF.</p>
        </div>
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 px-3.5 py-1.5 text-xs font-bold text-emerald-700 self-start sm:self-auto">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Encrypted storage decrypted securely on export
        </div>
    </div>

    <div class="pdfb-steps mb-5">
        <div class="pdfb-step"><b>1</b>Select residents</div>
        <div class="pdfb-step"><b>2</b>Review and arrange pages</div>
        <div class="pdfb-step"><b>3</b>Generate one PDF</div>
    </div>

    <!-- Filter & Selection Panel -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm mb-5">
        <form method="GET" action="<?php echo base_url('admin/requests/pdf-builder'); ?>" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Program</label>
                <select name="type" onchange="this.form.submit()" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 focus:border-rose-400 focus:bg-white outline-none">
                    <option value="">All Programs</option>
                    <?php foreach (['educational', 'medical', 'burial', 'employment', 'transportation'] as $pt): ?>
                        <option value="<?php echo $pt; ?>" <?php echo ($selectedType ?? '') === $pt ? 'selected' : ''; ?>><?php echo ucfirst($pt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 focus:border-rose-400 focus:bg-white outline-none">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo ($selectedStatus ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo ($selectedStatus ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo ($selectedStatus ?? '') === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="completed" <?php echo ($selectedStatus ?? '') === 'completed' ? 'selected' : ''; ?>>Reviewed</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Resident</label>
                <select name="request_id" onchange="this.form.submit()" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 focus:border-rose-400 focus:bg-white outline-none">
                    <option value="">All Submitted Residents (<?php echo (int) ($totalAllResidents ?? 0); ?>)</option>
                    <?php foreach (($allResidentsList ?? []) as $resOpt): ?>
                        <option value="<?php echo (int) $resOpt['id']; ?>" <?php echo ((int) ($selectedRequestId ?? 0)) === (int) $resOpt['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($resOpt['fullname'] . ' (' . ucfirst($resOpt['request_type']) . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <a href="<?php echo base_url('admin/requests/pdf-builder'); ?>" class="flex-1 text-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Show All</a>
            </div>
        </form>
    </div>

    <!-- Filename & Options Panel (modeled on PDF-convert namebox) -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="pdfFilename" class="block text-sm font-bold text-gray-900 mb-1.5">Output PDF Name:</label>
                <input id="pdfFilename" type="text" value="<?php echo htmlspecialchars($defaultFilename ?? 'ALL_RESIDENTS_SUBMITTED_DATA'); ?>" placeholder="Enter PDF filename" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm font-medium text-gray-900 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none">
                <p class="text-xs text-gray-400 mt-1.5">Saved automatically as <code>.pdf</code> with all selected pages combined.</p>
            </div>
            <div class="flex flex-col justify-between">
                <label class="block text-sm font-bold text-gray-900 mb-1.5">Quick Page Controls:</label>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 cursor-pointer hover:bg-gray-50">
                        <input type="checkbox" id="includeCover" <?php echo count($matchedResidents ?? []) > 1 ? 'checked' : ''; ?> class="rounded text-rose-600">
                        Include Directory Cover Page
                    </label>
                    <button type="button" id="summariesOnlyBtn" class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">Summaries Only</button>
                    <button type="button" id="resetPagesBtn" class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">Restore All Pages</button>
                </div>
                <div id="builderStatus" class="text-xs font-semibold text-rose-600 mt-2">Drag any card to reorder, rotate images, or remove pages before generating the PDF.</div>
            </div>
        </div>
    </div>

    <!-- Pages Header -->
    <div class="flex items-center justify-between mb-3 px-1">
        <h2 class="text-lg font-bold text-gray-900">Document Pages</h2>
        <span id="pageCountBadge" class="rounded-full bg-gray-200/80 px-3 py-1 text-xs font-bold text-gray-700">0 pages</span>
    </div>

    <!-- Page Cards Grid -->
    <section id="pagesGrid" class="pdfb-grid"></section>

    <!-- Sticky Footer Form -->
    <form id="exportForm" method="POST" action="<?php echo base_url('admin/requests/export-residents-pdf'); ?>" class="pdfb-footer">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
        <input type="hidden" name="filename" id="formFilename" value="">
        <input type="hidden" name="bundle_title" id="formTitle" value="<?php echo htmlspecialchars($bundleTitle ?? 'Residents Submitted Data Export'); ?>">
        <input type="hidden" name="include_cover" id="formIncludeCover" value="1">
        <input type="hidden" name="items_json" id="formItemsJson" value="[]">
        <div class="text-xs text-gray-500">
            <span id="footerSummary" class="font-semibold text-gray-700"></span>
        </div>
        <div class="flex items-center gap-2.5">
            <button type="button" id="footerResetBtn" class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50">Reset</button>
            <button type="submit" id="generatePdfBtn" class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-rose-500/20 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fas fa-file-pdf mr-1.5"></i> Generate &amp; Download PDF
            </button>
        </div>
    </form>
</div>

<script>
(() => {
    'use strict';
    const initialPages = <?php echo sanitize_json($builderPages ?? []); ?>;
    let pages = initialPages.map((p, idx) => ({ ...p, uid: idx + 1 }));
    let dragUid = null;

    const grid = document.getElementById('pagesGrid');
    const countBadge = document.getElementById('pageCountBadge');
    const statusEl = document.getElementById('builderStatus');
    const footerSummary = document.getElementById('footerSummary');
    const generateBtn = document.getElementById('generatePdfBtn');
    const filenameInput = document.getElementById('pdfFilename');
    const includeCover = document.getElementById('includeCover');

    const esc = s => String(s ?? '').replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));

    function render() {
        const residentCount = new Set(pages.map(p => p.request_id)).size;
        countBadge.textContent = `${pages.length} page${pages.length === 1 ? '' : 's'}`;
        footerSummary.textContent = `${residentCount} resident${residentCount === 1 ? '' : 's'} · ${pages.length} page item${pages.length === 1 ? '' : 's'} ready`;
        generateBtn.disabled = pages.length === 0;

        if (!pages.length) {
            grid.innerHTML = '<div class="col-span-full text-center text-gray-400 py-14 px-6 border-2 border-dashed border-gray-200 rounded-2xl bg-white/70">No resident pages selected. Adjust filters or click Restore All Pages.</div>';
            return;
        }

        grid.innerHTML = pages.map((p, i) => {
            let previewHtml = '';
            if (p.type === 'summary') {
                previewHtml = `
                    <div class="pdfb-doc-sheet">
                        <div>
                            <div class="text-[9px] font-black uppercase tracking-wider text-rose-600 mb-1">Application Summary</div>
                            <div class="text-xs font-extrabold text-gray-900 leading-snug mb-1">${esc(p.resident_name)}</div>
                            <div class="text-[10px] text-gray-500 capitalize mb-2">${esc(p.program)} · ${esc(p.status)}</div>
                            <div class="space-y-1">
                                <div class="h-1.5 bg-gray-200 rounded w-full"></div>
                                <div class="h-1.5 bg-gray-200 rounded w-5/6"></div>
                                <div class="h-1.5 bg-gray-200 rounded w-4/6"></div>
                                <div class="h-1.5 bg-gray-100 rounded w-full mt-2"></div>
                                <div class="h-1.5 bg-gray-100 rounded w-3/4"></div>
                            </div>
                        </div>
                        <div class="text-[9px] font-mono text-gray-400 truncate">Ref: ${esc(p.reference)}</div>
                    </div>`;
            } else if (p.is_image && p.preview_url) {
                previewHtml = `<img src="${esc(p.preview_url)}" alt="${esc(p.label)}" loading="lazy" style="transform:rotate(${p.rotation || 0}deg)">`;
            } else {
                const badge = (p.ext || 'DOC').toUpperCase();
                previewHtml = `
                    <div class="pdfb-doc-sheet">
                        <div>
                            <span class="inline-block rounded bg-rose-100 text-rose-700 text-[9px] font-black px-1.5 py-0.5 mb-2">${esc(badge)}</span>
                            <div class="text-xs font-bold text-gray-900 leading-snug mb-1">${esc(p.label)}</div>
                            <div class="text-[10px] text-gray-500">${esc(p.resident_name)}</div>
                        </div>
                        <div class="text-[9px] text-gray-400">Embedded automatically in PDF</div>
                    </div>`;
            }

            const rotateBtns = p.is_image
                ? `<button type="button" data-act="left" class="flex-1 rounded-lg border border-gray-200 bg-gray-50 py-1.5 text-[11px] font-bold text-gray-700 hover:bg-rose-50 hover:border-rose-200">↶ Left</button>
                   <button type="button" data-act="right" class="flex-1 rounded-lg border border-gray-200 bg-gray-50 py-1.5 text-[11px] font-bold text-gray-700 hover:bg-rose-50 hover:border-rose-200">↷ Right</button>`
                : '';

            return `
                <article class="pdfb-card" draggable="true" data-uid="${p.uid}">
                    <div class="pdfb-preview">${previewHtml}</div>
                    <div class="p-3">
                        <div class="text-xs font-extrabold text-gray-900 truncate mb-0.5" title="${esc(p.resident_name + ' - ' + p.label)}">
                            <span class="pdfb-drag" title="Drag to reorder">⠿</span> Page ${i + 1} · ${esc(p.label)}
                        </div>
                        <div class="text-[11px] text-gray-400 truncate mb-2.5">${esc(p.resident_name)}</div>
                        <div class="flex gap-1.5">
                            ${rotateBtns}
                            <button type="button" data-act="delete" class="flex-1 rounded-lg border border-gray-200 bg-gray-50 py-1.5 text-[11px] font-bold text-rose-600 hover:bg-rose-50 hover:border-rose-200">Delete</button>
                        </div>
                    </div>
                </article>`;
        }).join('');
    }

    grid.addEventListener('click', e => {
        const btn = e.target.closest('[data-act]');
        if (!btn) return;
        const card = btn.closest('.pdfb-card');
        const uid = Number(card.dataset.uid);
        const idx = pages.findIndex(p => p.uid === uid);
        if (idx < 0) return;

        const act = btn.dataset.act;
        if (act === 'left') {
            pages[idx].rotation = ((pages[idx].rotation || 0) - 90 + 360) % 360;
        } else if (act === 'right') {
            pages[idx].rotation = ((pages[idx].rotation || 0) + 90) % 360;
        } else if (act === 'delete') {
            pages.splice(idx, 1);
            statusEl.textContent = 'Page removed from export.';
        }
        render();
    });

    // Native HTML5 drag-and-drop reordering (no CDN library needed)
    grid.addEventListener('dragstart', e => {
        const card = e.target.closest('.pdfb-card');
        if (!card) return;
        dragUid = Number(card.dataset.uid);
        card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    grid.addEventListener('dragend', e => {
        const card = e.target.closest('.pdfb-card');
        if (card) card.classList.remove('dragging');
        grid.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
        dragUid = null;
    });
    grid.addEventListener('dragover', e => {
        e.preventDefault();
        const card = e.target.closest('.pdfb-card');
        grid.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
        if (card && Number(card.dataset.uid) !== dragUid) {
            card.classList.add('drag-over');
        }
    });
    grid.addEventListener('drop', e => {
        e.preventDefault();
        const card = e.target.closest('.pdfb-card');
        if (!card || dragUid === null) return;
        const targetUid = Number(card.dataset.uid);
        if (targetUid === dragUid) return;
        const from = pages.findIndex(p => p.uid === dragUid);
        const to = pages.findIndex(p => p.uid === targetUid);
        if (from >= 0 && to >= 0) {
            const [moved] = pages.splice(from, 1);
            pages.splice(to, 0, moved);
            statusEl.textContent = 'Page order updated.';
            render();
        }
    });

    const resetAll = () => {
        pages = initialPages.map((p, idx) => ({ ...p, uid: idx + 1 }));
        statusEl.textContent = 'Restored all resident pages in default order.';
        render();
    };
    document.getElementById('resetPagesBtn').addEventListener('click', resetAll);
    document.getElementById('footerResetBtn').addEventListener('click', resetAll);
    document.getElementById('summariesOnlyBtn').addEventListener('click', () => {
        pages = initialPages.filter(p => p.type === 'summary').map((p, idx) => ({ ...p, uid: idx + 1 }));
        statusEl.textContent = 'Showing resident application summaries only.';
        render();
    });

    document.getElementById('exportForm').addEventListener('submit', e => {
        if (!pages.length) {
            e.preventDefault();
            return;
        }
        document.getElementById('formFilename').value = filenameInput.value.trim() || 'ALL_RESIDENTS_SUBMITTED_DATA';
        document.getElementById('formIncludeCover').value = includeCover.checked ? '1' : '0';
        document.getElementById('formItemsJson').value = JSON.stringify(pages.map(p => ({
            type: p.type,
            request_id: p.request_id,
            field: p.field || '',
            rotation: p.rotation || 0
        })));
        statusEl.textContent = 'Generating combined PDF... your download will begin shortly.';
    });

    render();
})();
</script>

<?php require_once APP_PATH . '/views/layouts/admin_layout_close.php'; ?>

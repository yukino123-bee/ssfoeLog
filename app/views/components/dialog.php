<?php
/**
 * Confirmation / notice dialog (replaces the browser's alert() and confirm()).
 * Included once per page from layouts/header.php (and auth/login.php).
 *
 * Declarative use (no JavaScript needed):
 *   <form method="POST" ... data-confirm="Delete this announcement?"
 *         data-confirm-title="Delete announcement" data-confirm-button="Delete" data-confirm-tone="danger">
 *   <a href="..." data-confirm="...">
 * Scripted use:
 *   AppDialog.confirm({title, message, confirmText, cancelText, tone}).then(function (ok) { ... });
 *   AppDialog.notice({title, message, buttonText, tone});
 * tone: danger | warning | info
 */
?>
<div id="app-dialog" class="fixed inset-0 z-[300] hidden items-center justify-center p-4" role="alertdialog" aria-modal="true" aria-labelledby="app-dialog-title" aria-describedby="app-dialog-message">
    <div id="app-dialog-overlay" class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-gray-100">
        <div class="flex items-start gap-4">
            <div id="app-dialog-icon" class="w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0 text-lg"></div>
            <div class="min-w-0 flex-1">
                <h3 id="app-dialog-title" class="text-lg font-bold text-gray-900 break-words"></h3>
                <p id="app-dialog-message" class="mt-1.5 text-sm text-gray-600 leading-relaxed break-words"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <button type="button" id="app-dialog-cancel" class="rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors"></button>
            <button type="button" id="app-dialog-confirm" class="rounded-xl px-5 py-2.5 text-sm font-bold text-white transition-colors"></button>
        </div>
    </div>
</div>
<script>
(function () {
    var root = document.getElementById('app-dialog');
    if (!root) { return; }
    var els = {
        icon: document.getElementById('app-dialog-icon'),
        title: document.getElementById('app-dialog-title'),
        message: document.getElementById('app-dialog-message'),
        cancel: document.getElementById('app-dialog-cancel'),
        confirm: document.getElementById('app-dialog-confirm'),
        overlay: document.getElementById('app-dialog-overlay')
    };
    var tones = {
        danger:  { icon: 'fa-trash-alt',            iconClass: 'bg-rose-100 text-rose-600',   btn: 'bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500' },
        warning: { icon: 'fa-exclamation-triangle', iconClass: 'bg-amber-100 text-amber-700', btn: 'bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500' },
        info:    { icon: 'fa-info-circle',          iconClass: 'bg-slate-100 text-slate-700', btn: 'bg-optimum-dark hover:bg-optimum-red' }
    };
    var current = null; // { resolve, notice, previousFocus }

    function open(opts, notice) {
        return new Promise(function (resolve) {
            if (current) { close(false); }
            var tone = tones[opts.tone] || tones[notice ? 'info' : 'warning'];
            els.icon.className = 'w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0 text-lg ' + tone.iconClass;
            els.icon.innerHTML = '<i class="fas ' + tone.icon + '"></i>';
            els.title.textContent = opts.title || (notice ? 'Notice' : 'Please confirm');
            els.message.textContent = opts.message || '';
            els.confirm.className = 'rounded-xl px-5 py-2.5 text-sm font-bold text-white transition-colors ' + tone.btn;
            els.confirm.textContent = opts.confirmText || opts.buttonText || (notice ? 'OK' : 'Yes, continue');
            els.cancel.textContent = opts.cancelText || 'Cancel';
            els.cancel.style.display = notice ? 'none' : '';
            current = { resolve: resolve, notice: notice, previousFocus: document.activeElement };
            root.classList.remove('hidden');
            root.classList.add('flex');
            // Destructive actions start on "Cancel" so Enter cannot delete by accident.
            (opts.tone === 'danger' && !notice ? els.cancel : els.confirm).focus();
        });
    }

    function close(result) {
        if (!current) { return; }
        var c = current;
        current = null;
        root.classList.add('hidden');
        root.classList.remove('flex');
        if (c.previousFocus && c.previousFocus.focus) { try { c.previousFocus.focus(); } catch (e) {} }
        c.resolve(result);
    }

    els.confirm.addEventListener('click', function () { close(true); });
    els.cancel.addEventListener('click', function () { close(false); });
    els.overlay.addEventListener('click', function () { close(current && current.notice ? true : false); });
    document.addEventListener('keydown', function (e) {
        if (!current) { return; }
        if (e.key === 'Escape') { e.preventDefault(); close(current.notice ? true : false); }
        if (e.key === 'Tab') {
            var buttons = current.notice ? [els.confirm] : [els.cancel, els.confirm];
            var i = buttons.indexOf(document.activeElement);
            e.preventDefault();
            buttons[(i + (e.shiftKey ? -1 : 1) + buttons.length) % buttons.length].focus();
        }
    });

    window.AppDialog = {
        confirm: function (opts) { return open(opts || {}, false); },
        notice: function (opts) { return open(opts || {}, true); }
    };

    function optionsFrom(el) {
        return {
            message: el.getAttribute('data-confirm'),
            title: el.getAttribute('data-confirm-title') || undefined,
            confirmText: el.getAttribute('data-confirm-button') || undefined,
            cancelText: el.getAttribute('data-confirm-cancel') || undefined,
            tone: el.getAttribute('data-confirm-tone') || undefined
        };
    }

    // Forms: <form data-confirm="...">
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm') || form.__confirmed) { return; }
        e.preventDefault();
        e.stopImmediatePropagation();
        window.AppDialog.confirm(optionsFrom(form)).then(function (ok) {
            if (ok) { form.__confirmed = true; form.submit(); }
        });
    }, true);

    // Links and buttons: <a href data-confirm="...">
    document.addEventListener('click', function (e) {
        var el = e.target.closest ? e.target.closest('a[data-confirm]') : null;
        if (!el || el.__confirmed) { return; }
        e.preventDefault();
        window.AppDialog.confirm(optionsFrom(el)).then(function (ok) {
            if (ok) { el.__confirmed = true; window.location.href = el.href; }
        });
    }, true);
})();
</script>

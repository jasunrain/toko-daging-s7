{{--
    Pengganti alert()/confirm() bawaan browser, mengikuti desain aplikasi.

    JS:
        ui.toast('Pesan', { tone: 'warn' | 'error' | 'ok' | 'info', title: 'Judul' })
        ui.confirm({ title, message, confirmText, cancelText, tone: 'danger' | 'default' }).then(ok => …)

    Blade (tanpa JS tambahan): beri data-confirm pada <form> atau tombol submit.
        <form data-confirm="Pesan" data-confirm-title="Judul" data-confirm-ok="Ya, lanjut" data-confirm-tone="danger">
--}}

<dialog id="ui-confirm" class="ui-dialog" aria-labelledby="ui-confirm-title" aria-describedby="ui-confirm-message">
    <form method="dialog" class="w-[min(92vw,400px)]">
        <div class="flex gap-4 p-5">
            <span data-ui-icon class="ui-dialog-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <div class="min-w-0 pt-0.5">
                <h2 id="ui-confirm-title" class="text-[15px] font-bold tracking-tight"></h2>
                <p id="ui-confirm-message" class="mt-1.5 text-[13px] text-muted leading-relaxed"></p>
            </div>
        </div>
        <div class="flex justify-end gap-2 px-5 py-3.5 bg-sunken/60 border-t border-line">
            <button value="cancel" class="btn btn-secondary" data-ui-cancel>Batal</button>
            <button value="ok" class="btn btn-primary" data-ui-ok autofocus>Lanjutkan</button>
        </div>
    </form>
</dialog>

<div id="ui-toasts" class="no-print fixed z-[60] bottom-4 right-4 left-4 sm:left-auto flex flex-col items-end gap-2 pointer-events-none" aria-live="assertive"></div>

<script>
(function () {
    var icons = {
        warn: 'fa-triangle-exclamation',
        error: 'fa-circle-exclamation',
        danger: 'fa-triangle-exclamation',
        ok: 'fa-check',
        info: 'fa-circle-info',
        default: 'fa-circle-question'
    };

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    var ui = window.ui = {
        toast: function (message, opts) {
            opts = opts || {};
            var tone = opts.tone || 'info';
            var box = document.getElementById('ui-toasts');
            if (!box) return;

            var el = document.createElement('div');
            el.className = 'ui-toast ui-toast-' + tone;
            el.setAttribute('role', tone === 'error' || tone === 'warn' ? 'alert' : 'status');
            el.innerHTML =
                '<i class="fa-solid ' + (icons[tone] || icons.info) + ' ui-toast-icon"></i>' +
                '<div class="min-w-0 flex-1">' +
                    (opts.title ? '<p class="font-semibold text-ink">' + esc(opts.title) + '</p>' : '') +
                    '<p class="' + (opts.title ? 'text-muted mt-0.5' : 'text-ink') + '">' + esc(message) + '</p>' +
                '</div>' +
                '<button type="button" class="text-faint hover:text-ink -mr-1" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>';

            function close() {
                el.classList.add('is-leaving');
                setTimeout(function () { el.remove(); }, 160);
            }
            el.querySelector('button').addEventListener('click', close);

            // Pesan yang sama tidak menumpuk saat tombol diklik berulang.
            Array.prototype.forEach.call(box.children, function (c) {
                if (c.textContent === el.textContent) c.remove();
            });
            box.appendChild(el);
            while (box.children.length > 3) box.firstChild.remove();
            setTimeout(close, opts.duration || 3600);
        },

        confirm: function (opts) {
            if (typeof opts === 'string') opts = { message: opts };
            var dlg = document.getElementById('ui-confirm');
            if (!dlg || !dlg.showModal) return Promise.resolve(window.confirm(opts.message));

            var tone = opts.tone || 'danger';
            dlg.dataset.tone = tone;
            dlg.querySelector('#ui-confirm-title').textContent = opts.title || 'Yakin ingin melanjutkan?';
            dlg.querySelector('#ui-confirm-message').textContent = opts.message || '';
            dlg.querySelector('[data-ui-ok]').textContent = opts.confirmText || 'Lanjutkan';
            dlg.querySelector('[data-ui-cancel]').textContent = opts.cancelText || 'Batal';
            dlg.querySelector('[data-ui-icon] i').className = 'fa-solid ' + (icons[tone] || icons.default);

            return new Promise(function (resolve) {
                dlg.addEventListener('close', function done() {
                    dlg.removeEventListener('close', done);
                    resolve(dlg.returnValue === 'ok');
                });
                dlg.returnValue = '';
                dlg.showModal();
            });
        }
    };

    // Klik di luar kotak dialog = batal.
    document.addEventListener('click', function (e) {
        if (e.target.id === 'ui-confirm') e.target.close('cancel');
    });

    // data-confirm pada form atau tombol submit.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var src = e.submitter && e.submitter.hasAttribute('data-confirm') ? e.submitter : form;
        if (!src.hasAttribute('data-confirm') || form.dataset.confirmed === '1') return;

        e.preventDefault();
        ui.confirm({
            title: src.dataset.confirmTitle,
            message: src.dataset.confirm,
            confirmText: src.dataset.confirmOk,
            tone: src.dataset.confirmTone
        }).then(function (ok) {
            if (!ok) return;
            form.dataset.confirmed = '1';
            form.requestSubmit ? form.requestSubmit(e.submitter) : form.submit();
        });
    });
})();
</script>

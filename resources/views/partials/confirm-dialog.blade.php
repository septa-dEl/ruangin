{{-- Dialog konfirmasi global. Pakai di <form>: data-confirm-title, data-confirm-text, data-confirm-ok, data-confirm-tone="danger|default" --}}
<dialog id="confirm-dialog" aria-labelledby="cd-title" aria-describedby="cd-text"
        class="p-0 w-[calc(100%-32px)] max-w-md bg-white text-ink border border-line rounded-lg shadow-2xl backdrop:bg-deep/60 m-auto">
    <div class="corner-cut border-l-[3px] border-ink">
        <div class="px-6 pt-6 pb-2">
            <div class="ef-label text-muted mb-2" id="cd-tag">// Konfirmasi</div>
            <h2 id="cd-title" class="text-2xl font-bold leading-tight"></h2>
            <p id="cd-text" class="mt-2 text-sm text-muted"></p>
        </div>
        <div class="px-6 py-4 flex justify-end gap-2 bg-field mt-4">
            <button type="button" id="cd-cancel" class="h-10 px-4 rounded-lg border border-line bg-white text-sm font-semibold hover:bg-chip">Kembali</button>
            <button type="button" id="cd-ok" class="h-10 px-4 rounded-lg text-sm font-semibold bg-brand text-ink border-l-[3px] border-ink"></button>
        </div>
    </div>
</dialog>
<script>
    (function () {
        var dlg = document.getElementById('confirm-dialog');
        if (!dlg || typeof dlg.showModal !== 'function') { return; }
        var ok = document.getElementById('cd-ok'), pending = null, opener = null;
        function close() { dlg.close(); pending = null; if (opener && opener.focus) { opener.focus(); } }
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (!f.dataset || !f.dataset.confirmTitle || f.dataset.confirmed) { return; }
            e.preventDefault();
            pending = f; opener = e.submitter || document.activeElement;
            var danger = f.dataset.confirmTone !== 'default';
            document.getElementById('cd-title').textContent = f.dataset.confirmTitle;
            document.getElementById('cd-text').textContent = f.dataset.confirmText || '';
            document.getElementById('cd-tag').textContent = danger ? '// Tindakan permanen' : '// Konfirmasi';
            ok.textContent = f.dataset.confirmOk || 'Lanjutkan';
            ok.className = 'h-10 px-4 rounded-lg text-sm font-semibold border-l-[3px] border-ink ' + (danger ? 'bg-bad text-white' : 'bg-brand text-ink');
            dlg.showModal();
            document.getElementById('cd-cancel').focus();
        }, true);
        ok.addEventListener('click', function () {
            var f = pending; if (!f) { return; }
            f.dataset.confirmed = '1'; dlg.close();
            if (f.requestSubmit) { f.requestSubmit(); } else { f.submit(); }
        });
        document.getElementById('cd-cancel').addEventListener('click', close);
        dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } });
        window.addEventListener('pageshow', function (e) { if (e.persisted) { document.querySelectorAll('form[data-confirmed]').forEach(function (f) { delete f.dataset.confirmed; }); } });
    })();
</script>

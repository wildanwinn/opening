<style>
    #loadingBar {
        position: fixed;
        top: 0;
        left: 0;
        width: 0;
        height: 3px;
        z-index: 4001;
        background: var(--primary, var(--merah, #C81E30));
        opacity: 0;
        pointer-events: none;
        transition: width .35s ease, opacity .2s ease;
    }
    #loadingBar.aktif { opacity: 1; width: 78%; }
    #loadingOverlay {
        position: fixed;
        inset: 0;
        z-index: 4000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background: rgba(18, 14, 15, .44);
        backdrop-filter: blur(2px);
    }
    #loadingOverlay[hidden] { display: none !important; }
    .loading-kartu {
        display: flex;
        align-items: center;
        gap: .85rem;
        padding: .9rem 1.25rem;
        border-radius: 16px;
        background: var(--bg-panel, var(--kartu, #FFFFFF));
        color: var(--teks, #231819);
        border: 1px solid var(--border, var(--garis, #DDD3D1));
        box-shadow: var(--shadow-pop, 0 12px 32px rgba(25, 12, 14, .16));
        font-family: var(--font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
        font-size: .88rem;
        font-weight: 600;
    }
    .loading-putar {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: 3px solid color-mix(in srgb, var(--primary, var(--merah, #C81E30)) 22%, transparent);
        border-top-color: var(--primary, var(--merah, #C81E30));
        animation: loadingPutar .75s linear infinite;
        flex: none;
    }
    @keyframes loadingPutar { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) {
        .loading-putar { animation-duration: 1.8s; }
    }
</style>
<div id="loadingBar" aria-hidden="true"></div>
<div id="loadingOverlay" role="status" aria-live="polite" aria-modal="true" hidden>
    <div class="loading-kartu">
        <span class="loading-putar" aria-hidden="true"></span>
        <span id="loadingTeks">Memproses…</span>
    </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('loadingOverlay');
    var teks = document.getElementById('loadingTeks');
    var bar = document.getElementById('loadingBar');
    var tombolTerkunci = [];
    var timerBar = null;

    function tampil(pesan) {
        if (teks) teks.textContent = pesan || 'Memproses…';
        if (overlay) overlay.hidden = false;
        nyalakanBar();
    }

    function nyalakanBar() {
        if (!bar) return;
        bar.classList.add('aktif');
        clearTimeout(timerBar);
        timerBar = setTimeout(function () { bar.classList.remove('aktif'); }, 12000);
    }

    function sembunyi() {
        clearTimeout(timerBar);
        if (overlay) overlay.hidden = true;
        if (bar) bar.classList.remove('aktif');
        tombolTerkunci.forEach(function (b) { b.disabled = false; });
        tombolTerkunci = [];
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form || form.id === 'formEditData' || form.hasAttribute('data-no-loading') || form.target === '_blank') {
            return;
        }
        if (!form.noValidate && typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }
        var btn = e.submitter;
        var pesan = (btn && btn.getAttribute('data-loading-text')) || form.getAttribute('data-loading-text') || 'Memproses…';
        tampil(pesan);
        // Tunda penonaktifan tombol agar pasangan name/value tombol submit tetap terkirim ke server.
        setTimeout(function () {
            form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(function (b) {
                if (!b.disabled) {
                    b.disabled = true;
                    tombolTerkunci.push(b);
                }
            });
        }, 0);
    });

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }
        var a = e.target.closest('a[href]');
        if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-loading')
            || a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-edit-url') || a.hasAttribute('data-send-url')) {
            return;
        }
        var href = a.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }
        try {
            var tujuan = new URL(href, window.location.href);
            if (tujuan.origin !== window.location.origin) return;
            if (tujuan.pathname === window.location.pathname && tujuan.search === window.location.search && tujuan.hash) return;
        } catch (err) {
            return;
        }
        nyalakanBar();
    });

    window.addEventListener('pageshow', sembunyi);
})();
</script>
